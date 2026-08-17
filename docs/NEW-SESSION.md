# New Session Handoff

## Start here

1. Read `AGENTS.md`, `DESIGN.md`, `docs/PRODUCT.md`, and this file.
2. Read `openspec/changes/valoric-launch/README.md`, then the capability spec for the slice you are implementing.
3. Inspect `git status`, current tests, and the relevant existing OpenSpec files.
4. Pick the first incomplete slice in `openspec/changes/valoric-launch/tasks.md`.
5. Read `docs/RECIPES.md` and write the smallest failing behavioral test or fixture.
6. For frontend work, keep the one-entrypoint `app.js` contract and use the UnoCSS/Tachyons preset spec.
7. Implement only that slice, then run the narrow checks and a visual review.

## Current truth

The repository already contains a PHP 8.1 kernel with `Grammar`, `LayoutEngine`, `SiteGenerator`, SQLite persistence, sessions, Stripe hooks, PHPUnit, and a vanilla jQuery studio. The product wedge is now recipe-first: catalog → module preview → deterministic remix → save/export. The existing OpenSpec proposal is broader than this wedge; use the roadmap in this directory as the next-session priority order.

## Working language

- **Intent:** user request in business language.
- **Params:** validated structured data.
- **Render:** deterministic HTML from params.
- **Fixture:** stable input/output used for regression and review.
- **Recipe:** a reusable one-page composition, not a rendered HTML blob.
- **Module:** a composable section with a narrow data contract.
- **Slice:** complete user-visible path through the relevant layers.

## Review gates

- Behavior: happy path, empty state, failure state, reload/round trip.
- Design: hierarchy, tokens, contrast, responsive layout, focus/keyboard use.
- Code: smallest seam, no duplicated domain rule, no mutation of shared state.
- Evidence: test output plus a short `docs/reviews/<slice>.md` note.

## Stop conditions

Stop and split the work if the slice needs a new framework, a broad refactor, a new persistence model unrelated to the user path, or more than one independently reviewable behavior.
