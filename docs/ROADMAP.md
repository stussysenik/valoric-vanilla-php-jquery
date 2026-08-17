# Valoric Vertical-Slice Roadmap

This replaces the broad kernel checklist for the next implementation session. The kernel is organized around recipes and modules; AI operates on structured recipe data and never owns the renderer.

## Slice 1 — Recipe catalog to credible preview

**Type:** AFK · **Blocked by:** none

User browses three curated recipes, chooses one, enters a business description, and sees a responsive preview with loading, empty, error, and success states.

Done when:

- one deterministic fixture renders without an API key;
- each recipe has a stable id, label, tags, section order, and defaults;
- the catalog can be extended without changing the renderer;
- the preview works at narrow and wide widths;
- generated/user content is escaped;
- a focused test covers the request-to-render path;
- a reviewer can judge the result in under two minutes.

## Slice 2 — CodePen-like module remix

**Type:** AFK · **Blocked by:** Slice 1

User selects a module in the recipe, changes one structured field, and sees the result without losing unrelated content. A “shuffle/remix” action changes only the selected module using a seeded deterministic variant.

Done when:

- the edit is represented as data, not string surgery;
- unchanged fields remain unchanged;
- the rendered output remains deterministic;
- module contracts are data-first and reusable across recipes;
- remix can be undone;
- the editor exposes a clear save/revert state.

## Slice 3 — AI as a playful recipe copilot

**Type:** AFK · **Blocked by:** Slice 2

User asks for a focused change such as “make this feel more premium” or “swap the proof section for testimonials”; AI returns a validated recipe patch that the user previews before applying.

Done when:

- AI can propose a patch against a known recipe/module contract;
- invalid or oversized patches are rejected safely;
- preview and undo work exactly as for manual edits;
- a deterministic local fallback keeps the interaction demonstrable without a key.

## Slice 4 — Save, reopen, export

**Type:** AFK · **Blocked by:** Slice 3

An authenticated user saves a project, reopens it from the dashboard, and downloads usable HTML.

Done when:

- ownership is enforced server-side;
- the round trip preserves parameters and output;
- export has a visible success/error state;
- one integration test covers create → reopen → export.

## Slice 5 — B2B workspace limits

**Type:** HITL · **Blocked by:** Slice 4

User sees project count, plan capability, and a useful upgrade path without interrupting the core loop.

Done when:

- limits are enforced in one domain boundary;
- UI explains the next action when a limit is reached;
- Stripe remains optional in local development;
- pricing language is approved before implementation.

## Slice 6 — Visual quality gate

**Type:** HITL · **Blocked by:** Slice 3

Each archetype has a fixture and a short review record for hierarchy, contrast, responsive behavior, and content credibility.

Done when:

- token usage is inspectable;
- critical states have been reviewed at two widths;
- known compromises are recorded rather than silently carried.

## Recipe kernel contract

Keep the first contract small and serializable:

```json
{
  "id": "saas-signal",
  "name": "SaaS Signal",
  "tags": ["saas", "b2b", "conversion"],
  "modules": [
    {"type": "hero", "variant": "split", "props": {"eyebrow": "..."}},
    {"type": "proof-strip", "variant": "logos", "props": {}},
    {"type": "feature-grid", "variant": "three-up", "props": {}}
  ]
}
```

The renderer consumes this shape. Catalog metadata, manual controls, AI patches, saved projects, and fixtures all operate on it.

## Commit shape

Prefer one commit per completed slice. Keep each commit reversible, testable, and under roughly one atomic change. Do not split commits by file type.
