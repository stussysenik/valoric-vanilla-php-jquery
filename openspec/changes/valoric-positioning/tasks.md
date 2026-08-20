# Implementation Tasks — Valoric Positioning

## Phase 1: Landing Page Alignment

- [ ] Update Landing view headline to communicate output, not process
- [ ] Add social proof or credibility indicators (recipe count, generation speed)
- [ ] Ensure starting price is visible without scrolling on desktop
- [ ] Add recipe preview gallery showing visual range (not just color swatches)

## Phase 2: Recipe Gallery Distinctiveness

- [ ] Audit current 5 recipes — do they produce visually distinct output?
- [ ] Ensure each recipe has distinct composition (not just palette swap)
- [ ] Add preview thumbnails that render actual recipe output (not placeholders)
- [ ] Add archetype labels to recipes for scannability

## Phase 3: Generation Speed Guarantees

- [ ] Benchmark deterministic generation (target: < 5 seconds)
- [ ] Add loading indicator after 1 second of generation
- [ ] Add timeout handling for LLM generation (60s max, recoverable error)
- [ ] Debounce live preview parameter changes (300ms → render in < 2s)

## Phase 4: Output Quality Bar

- [ ] Replace generic filler content ("Quality / Service / Value") with archetype-specific copy
- [ ] Add content coherence pass — distribute business description across sections
- [ ] Verify responsive rendering at 375px, 768px, 1440px for all recipes
- [ ] Add visual rhythm check — no two adjacent sections share the same background

## Phase 5: Export Parity

- [ ] Audit exported HTML for Valoric-specific references
- [ ] Verify export filename derivation from business name
- [ ] Ensure export works on all tiers (never gated)
- [ ] Test exported HTML opens and renders locally (offline)

## Phase 6: Pricing Clarity

- [ ] Add starting price to landing page (not buried in pricing page)
- [ ] Ensure pricing comparison shows volume limits, not quality gates
- [ ] Add "3 free generations" callout to landing page
- [ ] Remove any paywall prompts before first generation
