## Context

Current generator output is a structural skeleton with placeholder content. Every generated site looks the same regardless of business type. Features always say "Quality / Service / Value." Testimonials are "Sarah K." and "Mike R." Gallery is gray boxes. This is not sellable.

**Constraints:**
- Must work without API key (fallback deterministic content that's business-specific, not generic)
- Must remain deterministic (same params → same HTML)
- Must not add heavy dependencies (no npm packages for the generator itself)
- Must render fast (<2s for full page generation)
- Must be mobile-responsive out of the box

**Stakeholders:**
- End users (small business owners who need to look professional)
- Agency operators (who need client-ready output)

## Goals / Non-Goals

**Goals:**
- Generated sites look credible enough for a real business to use immediately
- Content is business-specific, not placeholder
- Imagery is contextually relevant (restaurant → food photos, not random)
- Typography matches business personality
- Determinism preserved (critical for testing + agent operations)

**Non-Goals:**
- Pixel-perfect design (good enough ≠ perfect)
- Custom CSS editing (that's the Haxe workbench's job)
- Animation or motion design
- Multi-page sites

## Decisions

### 1. Content: LLM generates copy, not just params
**Decision:** The LLM prompt returns structured content (headlines, descriptions, testimonials) alongside grammar params. When no API key, use deterministic content templates filled with business name + description.

**Rationale:** Real content is the single biggest quality lever. A good layout with bad content looks like garbage. Good content with a basic layout looks acceptable.

**Alternative rejected:** Content templates per archetype — too rigid, produces repetitive output.

### 2. Imagery: Free stock APIs (Unsplash Source / Pexels)
**Decision:** Generate image URLs at render time based on business keywords. Use Unsplash Source (`source.unsplash.com`) for zero-auth image fetching. Fall back to CSS gradient when no network.

**Rationale:** No API key needed. Zero dependencies. Works offline (falls back to gradient). URLs are deterministic per keyword.

**Alternative rejected:** Image generation via DALL-E — too slow, too expensive, not deterministic.

### 3. Typography: Google Fonts matched to archetype
**Decision:** Each archetype in `grammar.json` specifies a Google Fonts pairing. Loaded via `<link>` in head. Tone affects weight/spacing.

**Rationale:** Free, fast, no dependencies. Font choice dramatically affects perceived quality. A restaurant in Playfair Display feels different than in Roboto.

**AlternativeRejected:** Self-hosted fonts — adds build step, complexity.

### 4. Visual variants: Section tone modifies CSS classes
**Decision:** Each section renderer accepts a `variant` parameter (1, 2, or 3) that selects different CSS layouts for the same content. Variant is derived from archetype + tone deterministically.

**Rationale:** Adds visual variety without adding complexity. Same code path, different CSS classes.

### 5. Fallback content: Business-aware templates
**Decision:** When no LLM key, content is generated from templates that incorporate business name, description, and archetype. Not "Quality / Service / Value" — instead, actual sentences derived from the business description.

**Rationale:** Must work 100% offline. Must still look business-specific.

## Risks / Trade-offs

- **[Stock photo relevance]** → Mitigation: use specific keywords ("sushi restaurant" not "food"), fall back to gradient
- **[Google Fonts load time]** → Mitigation: `preconnect` to fonts.googleapis.com, system font fallback
- **[LLM content quality variance]** → Mitigation: validate content length, fall back to template if too short
- **[Determinism with images]** → Mitigation: image URLs are keyword-derived, same keywords = same images

## Migration Plan

1. Add content fields to LLM prompt template
2. Extend `grammar.json` with font pairings + image keywords per archetype
3. Refactor `SiteGenerator` to render content + images + fonts
4. Add deterministic fallback content generator
5. Update tests for new render output

Rollback: Git revert. No schema changes, no destructive changes.
