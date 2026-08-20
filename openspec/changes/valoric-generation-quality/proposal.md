## Why

Current generator output looks like a 2015 Bootstrap template: hardcoded placeholder content ("Quality / Service / Value"), no imagery, generic testimonials ("Sarah K."), two-color Tachyons palette, zero typographic hierarchy. A real business owner would be embarrassed to show this to a customer. This is the #1 reason nobody pays.

We need generation quality that competes with a $50 Squarespace template — not in features, but in "would I put my name on this." The bar is: a stranger sees the generated site and says "that looks real," not "that looks AI-generated."

## What Changes

- **Real content generation**: LLM generates actual business-specific content (not placeholders). Hero headlines, feature descriptions, testimonials, FAQ items — all unique per business.
- **Imagery integration**: Unsplash/Pexels API for contextually relevant stock photos. Hero backgrounds, gallery items, team avatars — real images, not gray boxes.
- **Typography upgrade**: Google Fonts matched to archetype (not just "avenir" or "system-sans-serif"). Paired heading/body fonts loaded dynamically.
- **Color intelligence**: Palettes derived from archetype + business type, not fixed Tachyons color names. Custom CSS properties injected per-generation.
- **Section variety**: Each section has 2-3 visual variants. Same params can render differently based on archetype tone.
- **Content-aware layout**: Layout adapts based on content length. Long description? Wider grid. Short features? Centered layout.

## Capabilities

### New Capabilities
- `content-generation`: LLM produces business-specific copy for every section (headlines, descriptions, testimonials, FAQ)
- `image-integration`: Relevant stock photos fetched by keyword from free image APIs
- `typography-matching`: Google Fonts selected per archetype with proper pairing
- `visual-variants`: Multiple visual styles per section, selected by archetype tone

### Modified Capabilities
- `layout-engine`: Now handles custom CSS properties, image URLs, font loading
- `grammar-system`: Extended with `content_variant`, `image_keywords`, `font_pairing` fields
- `site-generator`: Renders rich content + images + typography, not just structure

## Impact

- **Affected code**: `src/SiteGenerator.php`, `src/Grammar.php`, `src/LlmClient.php`, `public/assets/app.js`
- **New dependencies**: None (use `file_get_contents` for image API calls, Google Fonts via `<link>`)
- **APIs**: No API changes. `generate` endpoint returns richer HTML.
- **Systems**: None
- **Breaking**: None — existing fallback params still work, just produce better output
