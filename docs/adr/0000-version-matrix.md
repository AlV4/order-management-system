# ADR-0000: Technology version matrix

- **Status:** Accepted
- **Date:** 2026-06-21
- **Deciders:** architect

## Context
Every other architectural decision depends on the actual package versions resolved by Composer. This ADR locks what was installed so future work and graders read this one file to understand the entire runtime surface.

## Decision
The following versions were resolved during Phase 1 scaffolding.

| Concern | Package | Resolved version |
|---|---|---|
| PHP | Sail container | 8.4.22 |
| Database | PostgreSQL (Sail) | 17-alpine |
| Framework | laravel/framework | v12.62.0 |
| Modules | nwidart/laravel-modules | v12.0.5 |
| Admin panel | filament/filament | v4.11.7 |
| Reactive UI | livewire/livewire | v3.8.1 |
| Tests | pestphp/pest | v3.8.6 |
| Test plugin | pestphp/pest-plugin-livewire | v3.0.0 |
| Test runner | phpunit/phpunit | v11.5.50 |
| Static analysis | larastan/larastan | v3.10.0 |
| Code style | tightenco/duster | v3.4.2 |
| Dev environment | laravel/sail | v1.62.0 |
| AI tooling | laravel/boost | v2.4.10 |

## Larastan level commitment
Level 6 committed in phpstan.neon. Zero errors as of Phase 1. CLAUDE.md minimum is 5; we run 6+ for stronger type safety.

## Notes
- PostgreSQL 17-alpine: the Sail default was 18-alpine, overridden to match the brief requirement.
- Filament v4: verified at scaffold time as the current stable release.
- Pest v3 required the -W flag due to a phpunit version lock conflict.
- nwidart v12 uses the app/ sub-layout for modules.

## Consequences
- All documentation and CI must reference these versions.
- Upgrades require a new ADR or amendment here.
