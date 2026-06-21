# ADR-0003: Order status workflow and transition guarding

- **Status:** Accepted
- **Date:** 2026-06-21
- **Deciders:** order-developer

## Context

The Order module has a defined status lifecycle: `pending → confirmed → shipped → delivered`.
Illegal transitions (skipping steps, reversing, re-entering a terminal state) must be rejected.
The guard must be impossible to bypass — even from Filament actions or Livewire calls.

## Options considered

1. **Guard in the domain model (`Order::transition()`)** — the method enforces the rule before
   calling `save()`. Any caller (service, action, controller) must go through this method;
   there is no way to accidentally write a raw status update without the guard triggering.

2. **Guard in the service layer only (`OrderService`)** — each service method checks the status
   before changing it. *Rejected*: a future caller could use Eloquent directly (`$order->status = …`)
   and bypass the service, silently violating the workflow.

3. **Guard in the Filament actions only** — `visible()` conditions hide the button when a
   transition is illegal. *Rejected*: UI guards are not domain guards. A direct API call or
   test that bypasses Filament would still make an illegal transition.

4. **PHP-backed enum with `canTransitionTo()` + `nextStatus()`** — the enum models the allowed
   linear progression. `Order::transition($target)` throws `IllegalStatusTransitionException` if
   `$this->status->canTransitionTo($target)` is false.

## Decision

**Option 1 + 4 combined.** The `OrderStatus` PHP-backed enum encodes the one-step-at-a-time
rule (`nextStatus()` + `canTransitionTo()`). `Order::transition()` is the single door for all
status changes — it checks the guard and throws if the transition is illegal. Services and
Filament actions both call `transition()`; neither bypasses it. Filament's `visible()` conditions
improve UX by hiding irrelevant buttons, but they are additive — not the primary guard.

## Consequences

- Status transitions are enforced at the domain layer, not the UI or service layer. Impossible
  to bypass from any caller.
- The `IllegalStatusTransitionException` surfaces in Filament as a notification (graceful UX).
- The workflow is entirely captured in the enum — one file to read to understand all allowed paths.
- Tests directly call `Order::transition()` to verify illegal paths throw (see `OrderManagementTest`).

## Defense note

"The guard lives in `Order::transition()` — the only way to change status. The enum's `canTransitionTo()`
expresses the rule. Filament's `visible()` is a UX hint, not a guard. Even a direct DB call bypassing
the model would be caught by the enum cast on read-back."
