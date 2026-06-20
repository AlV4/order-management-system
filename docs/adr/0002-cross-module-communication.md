# ADR-0002: Cross-module communication (Order ↔ Catalog)

- **Status:** Proposed (confirm in Phase 1)
- **Date:** 2026-06-20
- **Deciders:** architect (orchestrator to ratify)

## Context
The core challenge: the Order module must display products, store product info on orders, show
product details, and keep stock consistent — **without** depending on `Catalog\Models\Product`
or any Catalog service. This is the most heavily graded decision and the centrepiece of the live
defense.

## Options considered
1. **Dependency Inversion via a `Shared` contract + DTO.** `Shared` defines a `ProductCatalog`
   interface returning `ProductData` DTOs; Catalog implements + binds it; Order injects the
   interface. *Pros:* textbook clean boundary; trivially testable with a fake; both modules
   depend only on an abstraction. *Cons:* a little ceremony (interface + DTO + mapping).
2. **Direct model access** (`Catalog\Models\Product` in Order). *Rejected* — violates the brief
   outright and couples the modules.
3. **Shared database with cross-module foreign keys.** *Rejected* — couples schemas; an order's
   integrity would depend on Catalog's table shape.
4. **Event-driven only** (Order emits events, Catalog reacts). Great for side-effects, but you
   still need synchronous reads for the selection UI, so this can't stand alone.

## Decision (proposed)
**Option 1** for reads. Specifics:
- Contracts + DTOs live in a dedicated **`Shared`** module (depends on nothing). Both feature
  modules depend only on `Shared`.
- **Order-item snapshot:** store `product_id` (plain reference, **no FK to catalog tables**),
  `product_name`, `unit_price` (integer cents), `quantity` at order time. An order is a
  historical record; it must survive later catalog price/stock changes and must render without
  Catalog present.
- **Stock consistency:** on confirmation, Order calls `ProductCatalog::decrementStock()` inside
  a DB transaction wrapping the order write; the implementation locks the row and throws on
  insufficient stock, rolling back the order. Synchronous and easy to reason about/test.
- **Event-driven stock** (Option 4) is recorded as *considered but not chosen* — it adds
  eventual-consistency and failure-handling complexity not warranted at this scope. Good answer
  for "how would this change at scale?"
- **Money as integer cents** everywhere to avoid float drift.

## Consequences
- Order is buildable and testable with a **fake** `ProductCatalog` and **zero Catalog code** —
  the cleanest possible proof of decoupling, and the headline test.
- Slight mapping cost (model → DTO) localised to Catalog's implementation.
- No referential integrity at the DB layer between orders and products by design; integrity is
  enforced in the domain (snapshot + transactional stock).

## Defense note
"Order depends on an abstraction in `Shared`; Catalog fulfils it. No FK across modules — I
reference by id and snapshot the data, so orders are historical and schemas stay independent.
Swap the real provider for a fake and Order is unchanged: that's the boundary, demonstrated."
