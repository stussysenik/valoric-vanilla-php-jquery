# Valoric Ship — Grilled Specs for B2B Launch

This change set takes Valoric from "works on my machine" to "ready to charge B2B customers." Every spec here is written at implementation-ready precision — no ambiguity, no hand-waving, no "figure it out later."

## Philosophy: "Grill Me"

Inspired by Matt Pocock's approach to TypeScript and API design, these specs are grilled:

- **Every type is explicit.** No `mixed`, no `array`, no vague "metadata" bags. If a field exists, its type, shape, constraints, and nullability are stated.
- **Every contract has a boundary.** Inputs are validated at the edge. Outputs are typed. Side effects are enumerated. Failures are classified.
- **Every edge case is covered.** Empty states, duplicate submissions, race conditions, malformed data, missing configs — each has a stated behavior.
- **Seams are behavioral, not architectural.** We specify what a component *does*, not what framework it uses. The implementation chooses the how.

## Specs

1. **Recipe Kernel** — The immutable catalog, document model, and validation contract
2. **Patch Engine** — Deterministic, reversible, type-safe document transformations
3. **Workspace & Auth** — Session hardening, CSRF, ownership boundaries, rate limits
4. **Billing & Entitlements** — Stripe contract, webhook verification, plan enforcement
5. **Publishing & Export** — Immutable snapshots, public routes, security headers
6. **Deployment & Ops** — Health checks, backups, rollback, smoke verification

## Implementation order

Specs are ordered by dependency. Implement in sequence. Each spec is independently testable and reversible.

```
Recipe Kernel → Patch Engine → Workspace & Auth → Billing & Entitlements → Publishing & Export → Deployment & Ops
```

## Commit strategy

One commit per spec. Each commit:
- Adds the spec file
- Implements the behavior
- Adds tests that prove the behavior
- Keeps the existing test suite green
