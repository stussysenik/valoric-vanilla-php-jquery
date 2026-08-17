---
name: valoric-rapid-prototyping
description: Drive Valoric product work through small, end-to-end tracer-bullet slices. Use when planning or implementing the layout engine, prompt-to-preview flow, B2B workspace behavior, or rapid prototypes in this repository.
---

# Valoric Rapid Prototyping

## Workflow

1. Read `docs/PRODUCT.md`, `docs/RECIPES.md`, `docs/ROADMAP.md`, `docs/NEW-SESSION.md`, and the relevant OpenSpec file.
2. State the user-visible behavior in one sentence.
3. Find the smallest existing seam that can carry it. Prefer recipe/module data, pure transformations, and deep modules with small interfaces.
4. Add one behavioral fixture/test before implementation when the behavior is not already observable.
5. Implement the complete path: input, domain data, render/API boundary, UI state, and persistence only when required.
6. Run focused checks, inspect the diff, and record one review note.

## Constraints

- Preserve the vanilla PHP/jQuery stack.
- Keep recipes serializable and catalog sources immutable; projects are forks.
- Let AI propose validated patches; keep HTML generation deterministic and local.
- Treat params as immutable values; return new values from transformations.
- Keep UI handlers thin: dispatch intent, render state.
- Keep each commit to one reversible slice.
- Prefer deleting or composing code over adding flags to existing responsibilities.

## Completion

A slice is complete only when its happy path, failure state, deterministic behavior, and review evidence are present. If two independent behaviors appear, split the slice before coding.
