# Design: Valoric Launch

## Domain model

`User` owns `Workspace`.

`Workspace` owns `Project` records and has a `PlanEntitlement`.

`Recipe` is immutable catalog data. A `Project` stores a forked recipe document.

`Module` is a typed, renderable section inside a recipe/project document.

`Patch` is a validated immutable transformation against a project document. Manual edits and AI suggestions produce the same patch shape.

`Publication` is a rendered project snapshot with a status and public identifier.

## Core document

```json
{
  "recipe_id": "saas-signal",
  "version": 1,
  "theme": {"palette": "ocean", "tone": "professional"},
  "modules": [
    {"id": "hero-1", "type": "hero", "variant": "split", "props": {"headline": "..."}},
    {"id": "proof-1", "type": "proof-strip", "variant": "logos", "props": {}}
  ]
}
```

The renderer consumes only validated documents. It never consumes raw model output, SQL fragments, or client-provided HTML.

## Seams

- `RecipeCatalog`: list, get, and fork immutable recipes.
- `DocumentValidator`: validate recipe documents and patches.
- `PatchEngine`: apply/revert patches without mutation.
- `SiteRenderer`: deterministic document → HTML.
- `ProjectRepository`: ownership-scoped persistence.
- `EntitlementService`: plan → capabilities and limits.
- `BillingGateway`: Checkout, Portal, and verified webhook translation.
- `Publisher`: render snapshot → export/publication.

These are behavioral seams, not a demand for a framework or a large abstraction layer.

## Frontend architecture

Keep one browser entrypoint, `public/assets/app.js`, for the vanilla jQuery studio. One file is an integration shell, not a reason to mix concerns: organize it into named pure sections for state, API, routing, view rendering, and event intents. Views render state; handlers dispatch intents to API endpoints. Every section must be testable through observable behavior or a pure function.

Use UnoCSS with the official `presetWind3` preset as the utility engine and a small local preset/shortcuts layer that provides Tachyons-compatible vocabulary where the current markup relies on it. Generate a committed `uno.css` artifact for the PHP server; do not introduce a second styling system. `DESIGN.md` remains the token contract.

UnoCSS configuration must explicitly select a preset because current CLI versions no longer assume one. Prefer `presetWind3` for the Tachyons-like utility compatibility required by this codebase; evaluate `presetWind4` in a separate change.

## Billing architecture

Use Stripe Billing with Checkout Sessions in subscription mode and Customer Portal. Use a `StripeClient` instance, dynamic payment methods, separate Products for each plan, verified webhook signatures, idempotency, and environment-managed secrets. Do not make entitlement decisions from a browser redirect alone.

## Deployment architecture

Single PHP application, SQLite with WAL, HTTPS reverse proxy or platform TLS, environment-injected secrets, writable data directory, scheduled backup, and a smoke-test endpoint that reports dependency health without exposing secrets.
