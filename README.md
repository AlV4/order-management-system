# Merchanto

A modular e-commerce **Order Management System**, built as a Laravel **modular monolith**.
This is a technical-assessment submission: alongside working code, it is optimised for
**clean module boundaries** and the author's ability to **defend every decision** live.

The headline design problem — and the most heavily graded one — is letting the **Order**
module work with products **without ever depending on the Catalog module's internals**. The
solution is Dependency Inversion through a `Shared` contract + DTO (see
[ADR-0002](docs/adr/0002-cross-module-communication.md)).

---

## Tech stack (exact resolved versions)

| Concern         | Package / tool                  | Version  |
|-----------------|---------------------------------|----------|
| Framework       | laravel/framework               | 12.62.0  |
| Runtime         | PHP (Sail container)            | 8.4.22   |
| Local toolchain | laravel/sail (Docker)           | 1.62.0   |
| Database        | PostgreSQL                      | 17       |
| Modules         | nwidart/laravel-modules         | 12.0.5   |
| Admin           | filament/filament               | 4.11.7   |
| Frontend        | livewire/livewire               | 3.8.1    |
| Tests           | pestphp/pest                    | 3.8.6    |
| Livewire tests  | pestphp/pest-plugin-livewire    | 3.0.0    |
| Static analysis | larastan/larastan (level 6)     | 3.10.0   |
| Code style      | tightenco/duster                | 3.4.2    |
| AI docs tooling | laravel/boost                   | 2.4.10   |

---

## Architecture at a glance

Three modules (via `nwidart/laravel-modules`, `app/` sub-layout):

```
Order ──depends on──▶ Shared ◀──implements── Catalog
                  (contracts + DTOs)
        (Dependency Inversion: both point at the abstraction)
```

- **`Shared`** — the abstraction layer. Holds the `ProductCatalog` contract, the `ProductData`
  DTO, and domain exceptions. Depends on nothing.
- **`Catalog`** — Products & Categories. Owns its models, migrations, factories, seeder, Filament
  CRUD, and the public storefront. **Implements** `ProductCatalog` (binds `CatalogProductService`).
- **`Order`** — Orders & OrderItems, a guarded status workflow, Filament admin, and the
  order create/view UI. **Consumes** `ProductCatalog` only — it never names a Catalog class.

### The cross-module solution (in one paragraph)

Order reads product data exclusively through `Modules\Shared\Contracts\ProductCatalog`, which
returns `Modules\Shared\Data\ProductData` DTOs — never Eloquent models. Catalog binds the
concrete `CatalogProductService` as a singleton; Order injects the **interface**. Order items
store a **snapshot** (`product_id` as a plain reference with **no cross-module foreign key**,
plus `product_name`, `unit_price`, `quantity`) captured at order time, so an order is a
historical record that survives later catalog changes. On confirmation, stock is decremented
through the contract inside a single `DB::transaction()` with row-level locking; if any item is
out of stock the whole transaction rolls back and the order stays `pending`. Money is integer
cents end-to-end to avoid float drift. Full rationale and rejected alternatives:
[ADR-0002](docs/adr/0002-cross-module-communication.md).

### Directory map

```
app/Providers/Filament/AdminPanelProvider.php    # one admin panel; discovers each module's resources
Modules/
  Shared/app/Contracts/ProductCatalog.php         # the boundary interface
  Shared/app/Data/ProductData.php                 # the DTO crossing the boundary
  Shared/app/Exceptions/                          # ProductNotFound / ProductOutOfStock
  Catalog/app/Models/{Product,Category}.php
  Catalog/app/Services/CatalogProductService.php  # implements ProductCatalog (model → DTO mapping)
  Catalog/app/Filament/Resources/                 # Product + Category CRUD
  Catalog/app/Livewire/ProductBrowser.php         # public storefront (/products)
  Catalog/database/seeders/CatalogDatabaseSeeder.php
  Order/app/Models/{Order,OrderItem}.php
  Order/app/Enums/OrderStatus.php                 # backed enum: the workflow + transition guard
  Order/app/Services/OrderService.php             # the ONLY Order touchpoint to the contract
  Order/app/Filament/Resources/                   # order admin + confirm/ship/deliver actions
  Order/app/Livewire/{CreateOrder,ViewOrder}.php  # order create/view
  Order/tests/Fakes/InMemoryProductCatalog.php    # fake binding — the decoupling proof
docs/
  adr/                                            # Architecture Decision Records (0000–0003)
  WALKTHROUGH.md                                  # requirement → code → rationale
tests/Feature/CrossModuleOrderIntegrationTest.php # real-provider end-to-end integration
```

---

## Prerequisites

- **Docker** (Desktop or Engine) — everything runs in Laravel Sail containers.
- On Windows, run from **WSL 2** (Ubuntu). The local host PHP/Node toolchain is not used.

> Port note: the default web port `80` was occupied during development, so this project uses
> **custom ports** — app on **8080**, Vite on **5174**, PostgreSQL forwarded on **5439**.
> These are set in `.env` (`APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT`).

---

## Setup & run (from a fresh clone)

A `Makefile` wraps every command below behind short names — `make` (or `make help`) lists them
all. The fast path:

```bash
make build    # build the whole app from scratch (deps, containers, key, DB + seed, assets)
make up       # start it later (copies .env.example → .env on first run)
make test     # run the full test suite and print the output
```

Common targets:

| Command       | What it does                                                        |
|---------------|---------------------------------------------------------------------|
| `make build`  | Full first-time build from a fresh clone (everything below, in order) |
| `make up`     | Start the containers; creates `.env` from `.env.example` if missing |
| `make down`   | Stop and remove the containers                                      |
| `make fresh`  | Drop, re-migrate and re-seed the database                          |
| `make test`   | Run the Pest feature suite and print the output                    |
| `make lint`   | Check code style (Duster) · `make fix` to auto-fix                 |
| `make stan`   | Static analysis (Larastan level 6)                                 |
| `make check`  | All quality gates: style + static analysis + tests                |
| `make user`   | Create a Filament admin user                                       |
| `make help`   | List all targets                                                   |

### Manual steps (what `make build` wraps)

```bash
# 1. Configure environment
cp .env.example .env

# 2. Install PHP dependencies (uses a throwaway Composer container, no host PHP needed)
docker run --rm -v "$(pwd)":/var/www/html -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs

# 3. Start the containers
./vendor/bin/sail up -d

# 4. App key, database, demo data
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed

# 5. Front-end assets
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Then open the app:

| Surface              | URL                                   |
|----------------------|---------------------------------------|
| Storefront (browse)  | http://localhost:8080/products        |
| Create an order      | http://localhost:8080/orders/create   |
| Filament admin panel | http://localhost:8080/admin           |

Tip: `alias sail='./vendor/bin/sail'` for interactive sessions.

### Admin login

`artisan migrate --seed` creates a demo user you can log into the Filament panel with:

- **Email:** `test@example.com`
- **Password:** `password`

To create another admin user: `make user` (or `./vendor/bin/sail artisan make:filament-user`).

The seeder also loads demo catalog data: **3 categories and 7 products** (one intentionally
out-of-stock, to demonstrate the stock guard).

---

## Tests & quality gates

```bash
make test     # Pest feature suite  → 54 passed (165 assertions)
make lint     # code style (Duster) → clean
make stan     # Larastan level 6    → zero errors
make check    # all three of the above, in sequence
```

Underlying commands, if you prefer to run them directly:

```bash
./vendor/bin/sail artisan test --compact
./vendor/bin/sail bin duster lint
./vendor/bin/sail bin phpstan analyse
```

Run a single module's tests with `--filter`, e.g.
`./vendor/bin/sail artisan test --filter=Order`.

### The decoupling, proven by tests

Two complementary suites demonstrate genuine Dependency Inversion:

- **Order module tests** (`Modules/Order/tests/`) run entirely against the **fake**
  `InMemoryProductCatalog` — **zero Catalog code is loaded**. Order is buildable and testable
  with no Catalog module present.
- **`tests/Feature/CrossModuleOrderIntegrationTest.php`** wires the **real**
  `CatalogProductService` over PostgreSQL and exercises the full loop end-to-end, including a
  test proving an order's snapshot **survives a later catalog price/name change**.

Isolation + real integration together = the boundary, demonstrated both ways.

---

## Comprehension layer (for the live defense)

- **[docs/adr/](docs/adr/)** — Architecture Decision Records (context, options, decision, why).
- **[docs/WALKTHROUGH.md](docs/WALKTHROUGH.md)** — every requirement mapped to where it lives in
  the code and why it's built that way.
