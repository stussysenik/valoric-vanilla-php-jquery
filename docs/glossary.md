# Valoric Glossary

## Core Concepts

### Recipe
A named one-page composition with section order, defaults, tags, and visual identity. Recipes are the starting point for every generated site. Example: "Bistro Signal" (restaurant), "Service Launch" (B2B SaaS).

### Module (Section)
A reusable page section with a narrow data contract. Examples: hero, features, gallery, menu, pricing, FAQ, testimonials, contact, team, hours. Each module renders differently based on archetype + tone.

### Archetype
A business category that determines defaults. Five archetypes: restaurant, shop, portfolio, service, landing. Each has default sections, hero style, tone, and suggested CTA.

### Tone
A voice and spacing density that affects visual rendering. Four tones: professional, friendly, playful, minimal. Controls font spacing, border radius, and section density.

### Palette
A color theme mapping to visual tokens. Five palettes: ocean, forest, sunset, mono, earth. Each defines primary, secondary, accent, background, and text colors.

### Lexicon
The closed parameter vocabulary. Every site is described by the same ~12 fields: business, tagline, palette, hero, sections, cta, tone, description, email, phone, location. The lexicon is the contract between the user, the LLM, and the renderer.

### Grammar
The validation + default-application engine. Reads `grammar.json`, validates params against the lexicon, and applies archetype defaults. The grammar is the gatekeeper: invalid params cannot be rendered.

### Layout Engine
The presentation layer. Resolves palettes to CSS, tones to spacing, archetypes to visual variants. Separated from content (SRP): the generator handles content, the layout engine handles presentation.

### Site Generator
The orchestrator. Takes validated params, resolves palette/tone/fonts/images, and renders complete HTML. Deterministic: same params → same HTML, always.

### Determinism
The property that same input always produces same output. Non-negotiable. Enables testing, billing integrity, and agent operations. Enforced by tests.

### Parametric Design
Every visual property is a named parameter (color, spacing, font, radius), never a literal. The visual state of a site is exactly the vector of parameter values. This is why the same recipe can look completely different for different businesses.

## Business Model

### Credit
The unit of value exchange. $1 USD = 10 credits. 1 site generation = 1 credit. Simple, no tiers, no commitment.

### Free Tier
2 generations without payment. Requires email verification. levelsio rule: let people try before they buy.

### BYOK (Bring Your Own Key)
Optional power-user feature. User provides their own OpenAI API key in Settings. When set, Valoric uses their key instead of the server-side key, and no credits are consumed.

### Stripe PaymentIntent
The payment mechanism. User enters credit card inline (never leaves Valoric). On success, credits are added to their account. On failure, no credits.

## Technical

### WebContainer
A browser-native Node.js runtime (from StackBlitz). Used for live preview: generated sites run in-browser, no server needed. Graceful degradation to static iframe if WebContainer fails.

### Tachyons
A functional CSS toolkit loaded from CDN. Provides atomic utility classes (`.pv5`, `.mw8`, `.center`). Valoric uses Tachyons for layout + custom CSS properties for theming.

### UnoCSS
An on-demand atomic CSS engine. Compiled via CLI to `public/assets/uno.css`. Matches the design tokens from DESIGN.md. Used for utility classes that Tachyons doesn't cover.

### Grammar.json
The single source of truth for recipes, lexicon, archetypes, palettes, and tones. Read by the Grammar class at runtime. Extending the site catalog = editing this file, not code.

### Fallback Params
Deterministic params generated without LLM. Used when no API key is configured. Derived from business name + description + archetype. Must still produce credible output.

## People

### levelsio
Peter Levels. Indie hacker philosophy: ship fast, iterate in public, revenue first, no bloat. The "levelsio stack" = vanilla PHP + jQuery, no framework, no build step, just ship.

### s3nik
The builder. Solo operator building Valoric across multiple stacks with autonomous agent infrastructure.
