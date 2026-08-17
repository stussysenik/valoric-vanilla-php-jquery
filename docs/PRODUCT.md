# Valoric Product Brief

## Product

Valoric is a B2B visual site-generation studio built around **recipes**: curated one-page compositions made from reusable sections and modules. A business owner or agency can browse a strong starting point, remix it with AI, and ship a credible site through a fast visual loop. The product is closer to a playful design workbench than a generic page toy: every result remains inspectable, editable, deterministic, exportable, and usable on mobile.

## Wedge

**Browse recipe → preview → remix one module → save/export.** Prompting is an accelerator inside the loop, not the whole product.

## Primary customer

Solo operators, small agencies, and implementation partners who repeatedly need a good first website for a real business. They pay for speed, repeatability, client handoff, and fewer blank-canvas decisions.

## Product principles

- Tight loop: every action should shorten time to a believable site.
- Recipe-first discovery: start from a good composition, not a blank canvas.
- Playful constraints: small experiments should be cheap, reversible, and visible.
- Deterministic core: the same structured input renders the same output.
- Opinionated defaults: professional before customizable.
- B2B evidence: projects, ownership, export, limits, and auditability matter.
- Thin vertical slices: each shipped change is demoable end to end.
- Small codebase: add a seam only when it reduces future change cost.

## Product model

- **Recipe:** a named one-page composition with section order, defaults, tags, and a visual thumbnail.
- **Module:** a reusable section with a narrow data contract, such as hero, proof strip, feature grid, pricing, or CTA.
- **Remix:** a deterministic transformation of recipe data, optionally suggested or applied by AI.
- **Fixture:** a stable recipe/input pair used for regression and visual review.

The inspiration is the browseable, curated catalog and section-level exploration of One Page Love, adapted into a tool that lets users move from reference to a working composition. One Page Love currently presents thousands of curated one-pagers and thousands of page sections, which validates the browse-first information architecture. [One Page Love home](https://onepagelove.com/) [One Page Love templates](https://onepagelove.com/templates?offline=1)

## v1 promise

“Pick a recipe, make it yours in minutes, and leave with a site you can show a client today.”

## Success signals

- First preview appears in under 30 seconds on a normal local/server run.
- A user can make and see a focused change without losing the current site.
- At least three business archetypes produce credible output from the same renderer.
- A saved project can be reopened and exported.
- Every release has a reproducible render fixture and a short visual review note.

## Out of scope for the next slice

Realtime collaboration, arbitrary CSS editing, marketplace templates, custom domains, mobile apps, multi-page information architecture, and a framework migration.
