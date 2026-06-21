# Architecture Decision Records

Short, honest records of *why* the system is built the way it is — the backbone of the live
defense. One decision per file: `NNNN-kebab-title.md`. Copy `template.md` to start a new one.
Write the ADR **when the decision is made**, while the reasoning is fresh. See the
`adr-authoring` skill.

Each ADR must list the options **rejected** and **why** — the brief explicitly asks you to
discuss alternatives and trade-offs.

## Status legend
`Proposed` (drafted ahead of build, to confirm) · `Accepted` · `Superseded by NNNN`

## Decision queue / index

| ADR | Decision | Status |
|-----|----------|--------|
| [0000](0000-version-matrix.md) | Lock the version matrix from what Composer resolves; choose the committed Larastan level | **Accepted** |
| [0001](0001-filament-module-resource-discovery.md) | How Filament discovers module resources (native vs bridge package) | **Accepted** |
| [0002](0002-cross-module-communication.md) | How Order uses Product data without depending on Catalog (the core challenge) | **Accepted** |
| [0003](0003-order-status-workflow-guarding.md) | Where the order status-transition guard lives (domain model + backed enum) | **Accepted** |

Money representation (integer cents) is recorded as a considered decision within ADR-0002 rather
than as a standalone record.

Keep this table current — it is the map graders and you will navigate by.
