# Recipe Kernel

## Why recipes

Blank-canvas generation asks users to make too many decisions. Recipes turn taste into a starting point: a complete one-page composition with enough opinion to look good and enough structure to remix.

## Catalog shape

Each recipe has:

- stable `id` and human `name`;
- tags for business type, intent, tone, and visual style;
- a module sequence;
- default content and theme tokens;
- a thumbnail or deterministic preview fixture;
- optional provenance and license metadata.

## Module shape

Every module has `type`, `variant`, and `props`. The renderer owns presentation. The module owns only its contract and fallback content. A module must be renderable alone so it can behave like a small CodePen: previewable, forkable, and replaceable.

Initial module vocabulary:

`hero`, `proof-strip`, `feature-grid`, `testimonial`, `logo-cloud`, `steps`, `pricing`, `faq`, `cta`, `footer`.

## Interactions

- Browse a recipe and preview it before selecting it.
- Hover/focus a module to reveal “edit”, “remix”, “replace”, and “ask AI”.
- Apply changes as patches, with preview and undo.
- Fork a recipe into a project; never mutate the catalog source.
- Save a useful recipe back to the workspace only after explicit user action.

## AI boundary

AI proposes structured patches, copy, or variant choices. It does not emit trusted HTML/CSS and it does not bypass validation. The deterministic renderer remains the source of truth.

## Starter catalog

1. **SaaS Signal** — B2B product, proof-led, conversion-focused.
2. **Local Expert** — service business, trust-led, contact-focused.
3. **Launch Note** — new product, announcement-led, signup-focused.

Three excellent recipes are more valuable than twenty shallow templates. Add a recipe only when it demonstrates a new composition or customer intent.
