# ADR-0001: Filament module-resource discovery

- **Status:** Proposed (confirm in Phase 1)
- **Date:** 2026-06-20
- **Deciders:** architect (orchestrator to ratify)

## Context
Filament resources live inside each module (`Modules/<Name>/app/Filament/Resources`), but a
Filament panel by default discovers resources from the app's own namespace. We need module
resources to register in one admin panel without breaking module independence — and we must be
able to explain the mechanism line by line.

## Options considered
1. **Native `discoverResources()` per module path** — point the panel provider at each module's
   Filament namespace/path. *Pros:* zero extra dependencies; standard Filament API; fully owned
   and explainable. *Cons:* one registration block per module (minor, explicit).
2. **Bridge package** (e.g. coolsam/modules, savannabits/filament-modules) — register a plugin
   per module; auto-discovery. *Pros:* less boilerplate, per-module panels possible. *Cons:* a
   third-party package whose internals you must understand to defend; another version to track
   against Filament v4; more magic, less ownership.
3. **Per-module Filament Plugin (hand-written)** — each module exposes a small Filament plugin
   registered in the panel. *Pros:* clean module API, no third party. *Cons:* slightly more
   code than option 1 for the same result here.

## Decision (proposed)
**Option 1 — native `discoverResources()` pointed at each module path.** Lowest dependency
surface, standard API, and maximally defensible ("every line is mine"). Revisit only if native
discovery proves unreliable with the installed Filament v4 + modules v12 combination, in which
case fall back to Option 3, then Option 2.

## Consequences
- Adding a module means one explicit discovery block — visible and intentional, not magic.
- No coupling to a bridge package's release cadence.
- If we later want isolated per-module panels, Option 3/2 become more attractive (note for scale).

## Defense note
"I register each module's resources via Filament's own `discoverResources` so there's no
third-party magic to explain — the wiring is explicit and entirely mine."
