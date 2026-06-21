# Code Walkthrough — requirement → implementation → rationale

A guided tour for the live defense. For each requirement from the brief: **what** it asks for,
**where** it lives in the code, and **why** it's built that way. Paths are relative to the repo
root.

---

## 1. Three modules via nwidart/laravel-modules

- **Requirement:** Two feature modules (Catalog, Order) plus a Shared abstraction, using
  `nwidart/laravel-modules`.
- **Where:** `Modules/Shared/`, `Modules/Catalog/`, `Modules/Order/` (each with a `module.json`
  and the `app/` sub-layout). Service providers: `Modules/*/app/Providers/*ServiceProvider.php`.
- **Why:** Physical module boundaries make the dependency direction visible and enforceable.
  `Shared` depends on nothing; both feature modules depend only on `Shared`. A single `app/Domain`
  folder would not give the same hard boundary or the per-module test isolation. See
  [ADR-0000](adr/0000-version-matrix.md) for version locking.

## 2. The cross-module contract (Order uses Product data without depending on Catalog)

- **Requirement:** Order must display products, store product info on orders, and keep stock
  consistent — without referencing `Catalog\Models\Product` or any Catalog service.
- **Where:**
  - Interface: `Modules/Shared/app/Contracts/ProductCatalog.php`
    (`listAvailable(): array`, `findById(int): ProductData`, `decrementStock(int, int): void`).
  - DTO: `Modules/Shared/app/Data/ProductData.php` (readonly `id`, `name`, `priceCents`,
    `stockQuantity`).
  - Implementation: `Modules/Catalog/app/Services/CatalogProductService.php` — the **only**
    place a Product model is mapped to a DTO (`toDto()`); bound as a singleton in
    `Modules/Catalog/app/Providers/CatalogServiceProvider.php`.
  - Consumers: `Modules/Order/app/Services/OrderService.php` and
    `Modules/Order/app/Livewire/CreateOrder.php` — both inject/resolve the **interface**, never
    the concrete class.
- **Why:** Dependency Inversion. Order and Catalog both point at an abstraction in `Shared`.
  Catalog can change its models freely; Order is unaffected as long as the contract holds. This
  is the central graded decision — full rationale and rejected options in
  [ADR-0002](adr/0002-cross-module-communication.md).

## 3. No cross-module foreign key; order items are snapshots

- **Requirement:** Store product info with orders; orders keep historical prices even if the
  catalog changes.
- **Where:** `Modules/Order/database/migrations/*_create_order_items_table.php` — `product_id`
  is a plain `unsignedBigInteger` (**no FK to catalog tables**); snapshot columns `product_name`,
  `unit_price` (integer cents), `quantity`. Captured at creation in `OrderService::createOrder()`.
- **Why:** An order is a historical record. A FK would couple the two modules' schemas and make
  an order's integrity depend on Catalog's table shape. Snapshotting means an order renders
  correctly even if the product is later renamed, repriced, or deleted — proven by tests in §11.

## 4. Money as integer cents

- **Requirement:** Correct, drift-free monetary values.
- **Where:** `price_cents` / `unit_price` / `total_amount` columns; `ProductData::$priceCents`;
  totals computed in `OrderService::createOrder()`.
- **Why:** Floating-point money accumulates rounding error. Integer cents is exact; formatting to
  a currency string happens only at the display edge. Recorded as a considered decision in
  [ADR-0002](adr/0002-cross-module-communication.md).

## 5. Catalog: models, migrations, factories, seeder

- **Requirement:** Product + Category with supporting data.
- **Where:** `Modules/Catalog/app/Models/{Product,Category}.php`;
  `Modules/Catalog/database/migrations/`; `Modules/Catalog/database/factories/`;
  `Modules/Catalog/database/seeders/CatalogDatabaseSeeder.php` (3 categories, 7 products, one
  out-of-stock). Wired into the app seeder via `database/seeders/DatabaseSeeder.php`.
- **Why:** Standard Laravel modelling. Casts are declared in the model `casts()` method (Laravel
  12 convention). The seeder gives reviewers realistic demo data and an out-of-stock row to
  exercise the stock guard.

## 6. Catalog: Filament CRUD

- **Requirement:** Admin management of products and categories.
- **Where:** `Modules/Catalog/app/Filament/Resources/` (Product + Category resources, with
  List/Create/Edit pages). Registered through the panel at
  `app/Providers/Filament/AdminPanelProvider.php`.
- **Why:** Filament v4 gives production-grade admin CRUD with minimal code. The panel discovers
  each module's resources natively (no bridge package) — see
  [ADR-0001](adr/0001-filament-module-resource-discovery.md).

## 7. Catalog: public storefront

- **Requirement:** Public product browsing.
- **Where:** `Modules/Catalog/app/Livewire/ProductBrowser.php` at route `/products`
  (`catalog.index`).
- **Why:** Livewire 3 component for an interactive, server-rendered browse experience without a
  separate SPA. It reads through Catalog's own models (it lives *inside* Catalog, so that is not a
  boundary crossing).

## 8. Order: entity + items

- **Requirement:** Order and OrderItem entities.
- **Where:** `Modules/Order/app/Models/{Order,OrderItem}.php`;
  `Modules/Order/database/migrations/`. `Order hasMany OrderItem` (intra-module FK
  `order_id → orders.id`).
- **Why:** Clean aggregate: the Order owns its items. The only FK is internal to the module; the
  external reference (`product_id`) is deliberately FK-free (§3).

## 9. Order: status workflow with an un-bypassable guard

- **Requirement:** `pending → confirmed → shipped → delivered`, rejecting illegal transitions.
- **Where:** `Modules/Order/app/Enums/OrderStatus.php` (backed enum with `canTransitionTo()`,
  `nextStatus()`, `label()`, `color()`); `Order::transition()` in
  `Modules/Order/app/Models/Order.php` is the single door for any status change and throws
  `IllegalStatusTransitionException` on an illegal move.
- **Why:** The guard lives in the **domain model**, not the UI or service layer, so no caller can
  bypass it. Filament's `visible()` conditions are an additive UX hint, not the guard. Rationale
  and rejected placements in [ADR-0003](adr/0003-order-status-workflow-guarding.md).

## 10. Order: snapshot + transactional stock consistency

- **Requirement:** Decrement stock on confirmation; stay consistent under failure.
- **Where:** `Modules/Order/app/Services/OrderService.php` — `confirmOrder()` wraps, in one
  `DB::transaction()`, a per-item `ProductCatalog::decrementStock()` call plus
  `Order::transition(OrderStatus::Confirmed)`. The implementation
  (`CatalogProductService::decrementStock()`) uses `lockForUpdate()` (SELECT FOR UPDATE) and
  throws `ProductOutOfStockException` on insufficient stock.
- **Why:** Synchronous, easy to reason about, and atomic: if any item is short, the whole
  transaction rolls back and the order stays `pending`. Row-level locking prevents oversell
  races. The event-driven alternative is documented as a "considered, not chosen — good answer at
  scale" in [ADR-0002](adr/0002-cross-module-communication.md).

## 11. Order: Filament admin + Livewire create/view

- **Requirement:** Admin order management and a customer-facing order flow.
- **Where:** `Modules/Order/app/Filament/Resources/` (order list/view + confirm/ship/deliver
  table actions that call the service, surfacing exceptions as notifications);
  `Modules/Order/app/Livewire/CreateOrder.php` (`/orders/create`) and `ViewOrder.php`
  (`/orders/{orderId}`, with `#[Locked]` on the id).
- **Why:** Admin actions route through `OrderService` → `Order::transition()`, so the same guard
  applies everywhere. `CreateOrder` resolves `ProductCatalog` from the container — the customer
  flow goes through the contract just like the rest of Order.

## 12. Tests — the full required matrix (Pest, feature only)

- **Requirement:** Product CRUD · order creation · cross-module via the contract · Filament admin
  interactions · Livewire behaviour. All green.
- **Where:**
  - `Modules/Catalog/tests/Feature/ProductManagementTest.php` — Filament Category + Product CRUD.
  - `Modules/Catalog/tests/Feature/ProductDisplayTest.php` — storefront Livewire + fake-binding.
  - `Modules/Order/tests/Feature/OrderCreationTest.php` — creation, snapshot, totals, stock,
    exceptions, Livewire (against the **fake** `InMemoryProductCatalog`).
  - `Modules/Order/tests/Feature/OrderManagementTest.php` — workflow guard, Filament actions,
    Livewire view.
  - `tests/Feature/CrossModuleOrderIntegrationTest.php` — **real** `CatalogProductService` over
    Postgres, end-to-end, plus **snapshot survives a later price/name change**.
- **Why:** Feature tests prove behaviour through the real seams. The two suites together are the
  decoupling proof: Order runs with a fake (no Catalog code), the integration test runs with the
  real provider. Current result: **56 passed / 167 assertions**.

## 13. Quality gates

- **Requirement:** Style clean; Larastan level 6+ with zero errors.
- **Where:** `phpunit.xml` (feature suites only — the brief is feature-tests-only);
  `phpstan.neon` (level 6, source fully analysed, tests excluded with a documented reason, **zero
  source-code ignores**); Duster config (Pint + TLint + PHP_CodeSniffer + PHP-CS-Fixer).
- **Why:** Level 6 with zero ignores on source code was achieved by eliminating dead code rather
  than suppressing errors — a defensible "no escape hatches" position.

## 14. CI

- **Requirement:** Automated checks on push/PR (Pest + Duster + Larastan).
- **Where:** `.github/workflows/ci.yml` — on every push/PR to `master`/`main`, against a
  PostgreSQL 17 service on PHP 8.4 + Node 22: installs Composer + npm deps, **compiles
  front-end assets** (`npm run build`), runs **migrations + seeders**, then the three quality
  gates — **Pest**, **Duster lint**, and **Larastan**.
- **Why:** The pipeline mirrors a fresh-environment setup (the brief asks you to test setup on a
  clean environment), so it verifies not just the three required gates but that the app builds,
  migrates, and seeds from scratch — continuously, not as a one-off.
