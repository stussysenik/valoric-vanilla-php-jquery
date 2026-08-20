# Generation Quality Spec

## ADDED Requirements

### Content Generation

**Requirement:** The system SHALL generate business-specific content for every section.

*GIVEN* a business description "Sakura Sushi, a Japanese restaurant in downtown Portland"
*WHEN* generating a site
*THEN* the hero headline SHALL be unique to Sakura Sushi (not a generic template)
*AND* the features section SHALL describe actual restaurant qualities (not "Quality / Service / Value")
*AND* the testimonials SHALL reference restaurant-specific experiences

**Requirement:** Without an API key, the system SHALL produce deterministic, business-aware content from templates.

*GIVEN* no API key is configured
*WHEN* generating a site for "Blue Ocean Plumbing"
*THEN* content SHALL incorporate "Blue Ocean Plumbing" in headlines and descriptions
*AND* features SHALL be derived from the business description text
*AND* output SHALL be deterministic (same input → same output)

**Requirement:** Content length SHALL be validated and bounded.

*GIVEN* LLM-generated content
*WHEN* any text field exceeds its domain constraint
*THEN* the system SHALL truncate with ellipsis
*AND* fall back to template content if LLM returns empty or too-short text

### Imagery

**Requirement:** Generated sites SHALL include contextually relevant imagery.

*GIVEN* a business of archetype "restaurant"
*WHEN* rendering the hero section
*THEN* the hero SHALL display a food/restaurant-themed background image
*AND* gallery sections SHALL show restaurant-relevant photos

**Requirement:** Imagery SHALL degrade gracefully without network access.

*GIVEN* the generated site is viewed offline
*WHEN* external images fail to load
*THEN* CSS gradient backgrounds SHALL display as fallback
*AND* the site SHALL remain visually complete

**Requirement:** Image URLs SHALL be deterministic per business keywords.

*GIVEN* the same business keywords
*WHEN* generating twice
*THEN* identical image URLs SHALL be returned

### Typography

**Requirement:** Each archetype SHALL use a matched Google Fonts pairing.

*GIVEN* archetype "restaurant" with tone "friendly"
*WHEN* rendering the site
*THEN* heading font SHALL be a serif or warm display font (e.g., Playfair Display)
*AND* body font SHALL be a clean readable font (e.g., Source Sans Pro)

*GIVEN* archetype "service" with tone "professional"
*WHEN* rendering the site
*THEN* heading font SHALL be a geometric sans-serif (e.g., Inter or Montserrat)
*AND* body font SHALL be a neutral sans-serif

**Requirement:** Fonts SHALL load without blocking render.

*GIVEN* a generated site
*WHEN* the page loads
*THEN* system fonts SHALL display immediately while Google Fonts load
*AND* no layout shift SHALL occur after fonts resolve

### Visual Variants

**Requirement:** Sections SHALL render in different visual styles based on archetype + tone.

*GIVEN* archetype "restaurant" tone "friendly"
*WHEN* rendering the features section
*THEN* a warm, image-rich layout variant SHALL be used

*GIVEN* archetype "service" tone "minimal"
*WHEN* rendering the features section
*THEN* a clean, spacious layout variant SHALL be used

**Requirement:** Variant selection SHALL be deterministic.

*GIVEN* the same archetype + tone
*WHEN* generating twice
*THEN* the same variant SHALL be selected

### Output Quality

**Requirement:** Generated sites SHALL pass a visual quality baseline.

*GIVEN* any generated site
*WHEN* rendered
*THEN* no placeholder text ("Lorem Ipsum", "Quality / Service / Value", "Sarah K.") SHALL appear
*AND* all images SHALL have alt text
*AND* the site SHALL be readable at 320px and 1440px viewport widths
*AND* color contrast SHALL meet WCAG AA for text on backgrounds
