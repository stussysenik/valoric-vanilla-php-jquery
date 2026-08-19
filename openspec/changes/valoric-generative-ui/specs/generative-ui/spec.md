# Spec: Generative UI

## ADDED Requirements

### R1 — Generative Entry

**Requirement:** The landing experience SHALL present a single focused input for
the business description, NOT a dashboard, a feature list, or a multi-step
wizard.

*GIVEN* a new user arriving at Valoric
*WHEN* they see the screen for the first time
*THEN* they see one clear prompt: describe their business
*AND* a primary "Generate" action
*AND* recipe cards below the fold as starting points (not the main event).

**Requirement:** Generating SHALL produce a live preview in under one second.

*GIVEN* the user has entered a business description (or picked a recipe)
*WHEN* they activate Generate
*THEN* a loading state shows for < 300ms (instant if cached)
*AND* the preview pane renders the full generated site
*AND* the input collapses into a compact "refine" bar so the preview dominates.

### R2 — Live Preview (the product)

**Requirement:** The preview SHALL be a framed, device-width viewport that
renders the actual generated HTML.

*GIVEN* a generated or published site
*WHEN* it is displayed
*THEN* it renders inside a device frame (desktop/tablet/mobile toggle)
*AND* the frame is the dominant element on screen — not a sidebar
*AND* switching device width reflows the preview live.

**Requirement:** Every input SHALL update the preview within 300ms.

*GIVEN* the preview is visible
*WHEN* the user types a business name, toggles a section, edits content, or
reorders sections
*THEN* the preview reflects the change within 300ms
*AND* the update is visually continuous (no full reload flash).

### R3 — Drag-and-Drop Section Refinement

**Requirement:** Sections SHALL be reorderable by drag.

*GIVEN* the preview is visible with multiple sections
*WHEN* the user grabs a section handle and drags it
*THEN* a live placeholder shows the drop position
*AND* dropping reorders the section
*AND* the preview re-renders in place within 300ms.

**Requirement:** Drag-and-drop SHALL be fully operable by keyboard.

*GIVEN* a section is focused
*WHEN* the user presses Space/Enter to "pick up," Arrow keys to move, and
Space/Enter to "drop"
*THEN* the section reorders exactly as it would by pointer
*AND* an audible/visible live region announces the new position
("Section 3 of 5").

**Requirement:** Sections SHALL toggle on and off from a section outline.

*GIVEN* the preview is visible
*WHEN* the user toggles a section in the outline panel
*THEN* the section appears/disappears from the preview within 300ms
*AND* the outline reflects the new order and visibility.

### R4 — Inline Content Editing

**Requirement:** Headlines, text, and CTAs SHALL edit inline.

*GIVEN* the preview is visible
*WHEN* the user clicks a headline or text block
*THEN* it becomes an editable field (input/textarea) in place
*AND* blur or Enter commits the change
*AND* the preview updates within 300ms.

### R5 — One-Action Publish

**Requirement:** Publishing SHALL be available from the generative screen.

*GIVEN* the user has a preview they are happy with
*WHEN* they activate "Publish"
*THEN* if unauthenticated, they are prompted to save (register modal)
*AND* if authenticated and under limit, the site publishes to a live URL
*AND* if authenticated and over limit, they are routed to pricing (402)
*AND* on success, the live URL is shown with a copy action — no page
navigation.

### R6 — Accessibility (non-negotiable)

**Requirement:** All interactive controls SHALL meet WCAG 2.1 AA.

*GIVEN* any interactive element
*WHEN* operated by keyboard, screen reader, or pointer
*THEN* it has a visible focus indicator, a programmatic name, and an
appropriate role
*AND* drag reordering has a keyboard equivalent (R3)
*AND* live preview updates are announced via an aria-live region
*AND* color is never the only indicator of state.

**Requirement:** The generative flow SHALL be usable without a pointer.

*GIVEN* a keyboard-only user
*WHEN* they describe a business, generate, edit content, reorder sections, and
publish
*THEN* every step is reachable and operable by keyboard alone.

## MODIFIED Requirements

### M1 — Catalog becomes a starting point, not the home

The existing recipe catalog SHALL move below the fold on landing. It remains
reachable but is no longer the first thing a user sees. The generative input
is the home.

## REMOVED Requirements

None — the existing generate/preview/publish API endpoints are reused
unchanged. This spec changes only the UI layer.
