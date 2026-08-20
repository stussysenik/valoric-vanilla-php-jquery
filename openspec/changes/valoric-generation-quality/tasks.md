## Generation Quality — Implementation Tasks

### 1. Content Generation Upgrade

- [ ] 1.1 Extend LLM prompt template to return structured content per section (headlines, descriptions, testimonials, FAQ items)
- [ ] 1.2 Create `src/ContentGenerator.php`: deterministic template-based content fallback when no API key
- [ ] 1.3 ContentGenerator extracts meaningful sentences from business description for features
- [ ] 1.4 ContentGenerator creates business-aware testimonials from business name + archetype
- [ ] 1.5 Add content length validation in Grammar (enforce min/max per field)
- [ ] 1.6 Write tests: content is deterministic, business-specific, length-bounded

### 2. Imagery Integration

- [ ] 2.1 Add `image_keywords` to `grammar.json` per archetype (restaurant: ["sushi", "restaurant-interior", "japanese-food"])
- [ ] 2.2 Create `src/ImageResolver.php`: keyword → Unsplash Source URL mapping
- [ ] 2.3 Unsplash Source URLs use `source.unsplash.com/featured/?{keywords}` format
- [ ] 2.4 Add CSS gradient fallback per palette (gradient matches palette primary→secondary)
- [ ] 2.5 Update `SiteGenerator` hero to use image background with gradient fallback
- [ ] 2.6 Update gallery section to use 3 different image keywords from archetype
- [ ] 2.7 All images include `alt` text from business context
- [ ] 2.8 Write tests: image URLs are deterministic, alt text present, fallback exists

### 3. Typography Matching

- [ ] 3.1 Add `font_pairing` to `grammar.json` per archetype (heading + body font names)
- [ ] 3.2 Create `src/Typography.php`: archetype → Google Fonts `<link>` tag generator
- [ ] 3.3 Link format: `https://fonts.googleapis.com/css2?family=Display+Name&family=Body+Name&display=swap`
- [ ] 3.4 Add `preconnect` to fonts.gstatic.com and fonts.googleapis.com in head
- [ ] 3.5 CSS uses `font-family` with system font fallback stack
- [ ] 3.6 Update head section in SiteGenerator to include font loading
- [ ] 3.7 Write tests: correct font pairings per archetype, valid Google Fonts URLs

### 4. Visual Variants

- [ ] 4.1 Add `visual_variant` method to `LayoutEngine` based on archetype + tone hash
- [ ] 4.2 Create 3 CSS class sets for features section (warm image-rich, clean minimal, bold graphic)
- [ ] 4.3 Create 3 CSS class sets for testimonials (card-based, quote-focused, avatar-left)
- [ ] 4.4 Create 3 CSS class sets for pricing (boxed, bordered, minimal)
- [ ] 4.5 Apply variant selection in each section renderer
- [ ] 4.6 Write tests: variant selection is deterministic, all variants render valid HTML

### 5. Fallback Content Templates

- [ ] 5.1 Create content templates per archetype that fill with business name + description
- [ ] 5.2 Restaurant: menu items from description keywords, testimonials about food/service
- [ ] 5.3 Service: feature bullets from description sentences, case-study style testimonials
- [ ] 5.4 Portfolio: project descriptions from business type, creative testimonials
- [ ] 5.5 Shop: product categories from description, customer review style testimonials
- [ ] 5.6 Landing: benefit bullets from description, user testimonials
- [ ] 5.7 Write tests: each archetype produces unique content, no placeholder text

### 6. Integration & QA

- [ ] 6.1 Wire ContentGenerator + ImageResolver + Typography into SiteGenerator render pipeline
- [ ] 6.2 All existing tests still pass (determinism, escaping, validation)
- [ ] 6.3 Generate one site per archetype and manually verify visual quality
- [ ] 6.4 Verify mobile readability at 320px for all 5 archetypes
- [ ] 6.5 Run lint pass on all new code
- [ ] 6.6 Update `unocss` tokens if needed for new spacing/typography
