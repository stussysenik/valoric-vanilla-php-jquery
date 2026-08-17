---
name: valoric-design-engineering
description: Improve Valoric interfaces with a fast visual loop and a disciplined design contract. Use when reviewing or implementing studio UI, generated site layouts, responsive behavior, states, tokens, or frontend polish.
---

# Valoric Design Engineering

## Workflow

1. Read the local `DESIGN.md` and identify the user task, primary action, and failure risk.
2. Review the current screen at narrow and wide widths before changing code.
3. Fix hierarchy and information scent first; then spacing, typography, states, and motion.
4. Use named CSS tokens and existing layout primitives. Add a token only when a real recurring concept exists.
5. Test loading, empty, error, success, focus, and reduced-motion behavior for the changed path.
6. Compare the result against the product promise and record concrete evidence in a review note.

## Quality bar

The interface should make the next action obvious, preserve user work, communicate system status, and remain credible with realistic business content. Visual novelty is secondary to speed, clarity, and responsive usefulness.

## Completion

Call the UI done only when the primary flow is understandable without explanation, the layout survives both target widths, tokens are inspectable, and no critical state is silent.
