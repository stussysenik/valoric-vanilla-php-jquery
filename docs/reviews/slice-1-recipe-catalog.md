# Slice 1 Review — Recipe Catalog to Credible Preview

**Date:** 2026-08-18
**Status:** PASS

## What was implemented

1. **`DocumentRenderer` (`src/DocumentRenderer.php`)** — A deterministic HTML renderer that consumes recipe documents (modules array). Supports all 18 module types from the spec vocabulary. Same document → byte-identical HTML, every time.

2. **`recipe-render` API endpoint** — Accepts `recipe_id` + business description fields, forks the recipe, fills module props, validates, and returns rendered HTML. No API key required.

3. **Recipe Catalog frontend (`#/recipes` route)** — Browse all catalog recipes in a responsive card grid. Click a recipe to open a detail view with:
   - Business input form (name, tagline, description, email, phone, location)
   - Live preview pane with device viewport switcher (desktop/tablet/mobile)
   - Explicit preview states: empty, loading, error, success
   - Back navigation to recipe list

4. **Navigation integration** — "Recipes" link in main nav (authenticated + guest), landing page CTA routes to catalog, command palette includes "Browse Recipe Catalog" (G R).

## Verification

### Request-to-render path (behavioral test)
- `tests/RecipeRenderTest.php` — 9 tests covering the full recipe → fork → fill → validate → render pipeline
- All 5 starter recipes render successfully through the complete path
- Determinism verified: same document → byte-identical HTML
- XSS escaping verified: `<script>`, `<img onerror>` all escaped to HTML entities
- Empty content renders without errors (empty state contract)
- Unknown module types silently skipped (forward compatibility)

### Test results
- **PHPUnit:** 285 tests, 972 assertions (was 276, +9 new)
- **Vitest UI:** 17 tests (unchanged)
- **Agent Evals:** 8/8 (unchanged)
- **ESLint:** 0 errors
- **PHP_CodeSniffer:** clean

### API contract
- `POST api.php {"action":"recipe-render","recipe_id":"...","description":"..."}` → `{"html":"...","document":{...},"recipe":{...}}`
- Error responses: `{"error":"Recipe not found"}`, `{"error":"Document validation failed","details":[...]}`
- All user content escaped via `htmlspecialchars(ENT_QUOTES | ENT_HTML5, 'UTF-8')`

## Design notes

- Recipe cards use hover elevation + accent border (consistent with existing feature-card pattern)
- Preview pane uses the same device-frame styling as the editor (`.device-tablet`, `.device-mobile`)
- The renderer uses Tachyons classes + CSS custom properties from `DESIGN.md` token contract
- Hero sections support three visual modes: inline gradient style, solid background class, or image placeholder class

## Known compromises

- Recipe catalog metadata (tags, description) comes from `grammar.json` — no dedicated database table yet. This is fine for the immutable catalog model.
- The preview iframe uses `srcdoc` for instant rendering — no server-side snapshot storage yet (that's Slice 4/5 scope).
- Device viewport switching resizes the iframe with CSS transforms — no actual viewport emulation. Good enough for visual review.

## What this enables (Slice 2 readiness)

With the renderer and document model in place, Slice 2 (module remix) can:
- Use `DocumentRenderer::renderModule()` to render individual modules
- Accept patches that modify specific module props
- Show before/after diffs in the preview pane
- All without touching the rendering seam
