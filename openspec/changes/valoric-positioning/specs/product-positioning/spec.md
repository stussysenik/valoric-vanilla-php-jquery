# Spec: Product Positioning — Observable Requirements for Messaging, UX, and Taste

## Type Contracts

### PositioningId
```typescript
type PositioningId = "factory"  // The single positioning of Valoric
```
Closed union. There is one positioning. It does not fork.

### CustomerSegment
```typescript
type CustomerSegment =
  | "freelance_web_generalist"    // Primary: builds 2-8 sites/month for clients
  | "small_agency"                // Secondary: 2-10 people, sites as part of branding
  | "developer_who_hates_design"  // Tertiary: backend/full-stack, occasional frontend
```

### JobToBeDone
```typescript
type JobToBeDone =
  | "show_progress_fast"           // New client, need something by Friday
  | "break_template_monotony"      // Every site looks the same
  | "eliminate_responsive_bugs"    // Tired of breakpoint fights
  | "handoff_portable_site"        // Client needs maintainable deliverable
```

### PositioningConstraint
```typescript
type PositioningConstraint =
  | "OUTPUT_IS_THE_PRODUCT"        // Every feature is judged by output quality
  | "SPEED_IS_A_FEATURE"           // Generation < 60s, deterministic < 5s
  | "PORTABLE_OVER_HOSTED"         // Export ≥ Publish in quality
  | "DETERMINISTIC_OVER_RANDOM"    // Core path is 100% deterministic
  | "CODE_AWARE_OVER_NOCODE"       // Don't hide CSS/HTML concepts
```

### TimeBudget
```typescript
type TimeBudget = {
  deterministic_render: 5000      // 5 seconds max for fallback generation
  llm_generation: 60000           // 60 seconds max for LLM-assisted generation
  first_contentful_paint: 2000    // 2 seconds max for generated site to render
  time_to_preview: 30000          // 30 seconds max from prompt to live preview
}
```

### SiteQuality
```typescript
type SiteQuality = {
  min_palette_variants: 5         // At least 5 visually distinct palettes
  min_tone_variants: 4            // At least 4 density/typography tones
  min_section_layout_variants: 2  // Each section has ≥ 2 layout variants
  min_recipes: 3                  // At least 3 recipes always available
  responsive_bps: [375, 768, 1440] // Must render correctly at these widths
}
```

## Behavioral Contracts

### Landing Page (First Impression)

The landing page MUST communicate within 10 seconds:

1. **What it does** — A headline that states the output (not the process)
2. **Who it's for** — Implicitly through the example businesses shown
3. **Why it's different** — "Deterministic, portable, yours to host anywhere" or equivalent
4. **What it costs** — Starting price visible without scrolling (on desktop)

#### Scenario: First-time visitor understands the product
- **GIVEN** a visitor with no prior knowledge of Valoric
- **WHEN** they land on the landing page
- **THEN** they can answer "what does this do?" within 10 seconds
- **AND** they can answer "who is this for?" within 10 seconds
- **AND** they can see the starting price without scrolling

#### Scenario: First-time visitor sees proof of quality
- **GIVEN** a visitor evaluating whether Valoric produces credible sites
- **WHEN** they view the recipe preview gallery
- **THEN** they see at least 3 distinct visual identities
- **AND** no two previews look like the same site with different colors
- **AND** each preview looks like a site they'd be proud to show a client

### Recipe Gallery (Inspiration)

The recipe gallery MUST demonstrate range:

1. Each recipe produces a **visually distinct** output
2. Distinctiveness comes from layout, typography, and color — not just color
3. At least one recipe per business archetype (restaurant, shop, portfolio, service, landing)
4. Previews render at desktop width by default
5. Switching between recipes shows fundamentally different compositions

#### Scenario: Recipe gallery shows visual range
- **GIVEN** a visitor browsing the recipe catalog
- **WHEN** they compare the Bistro Signal and Studio Reel recipes
- **THEN** the compositions are fundamentally different (not just colors swapped)
- **AND** one feels warm/spacious while the other feels minimal/dense

### Generation Speed (Performance)

The system MUST respect time budgets:

1. Deterministic generation (no API key): completes in < 5 seconds
2. LLM-assisted generation (with API key): completes in < 60 seconds
3. Live preview renders within 2 seconds of parameter change (debounced)
4. The user never stares at a spinner for more than 5 seconds without feedback

#### Scenario: Deterministic generation is fast
- **GIVEN** a user with no API key configured
- **WHEN** they generate a site
- **THEN** the preview appears within 5 seconds
- **AND** the system shows a progress indicator after 1 second

#### Scenario: AI generation provides feedback
- **GIVEN** a user with an API key configured
- **WHEN** they generate a site with AI
- **THEN** they see a loading state within 1 second
- **AND** they see the preview within 60 seconds
- **AND** if generation fails, they see a recoverable error (not a blank screen)

### Output Quality (Taste)

Generated sites MUST meet a quality bar:

1. No two sections look identical (visual rhythm)
2. Headings have a clear hierarchy (size, weight, spacing)
3. Colors are perceptually uniform (oklch-based tokens)
4. Spacing follows a consistent rhythm (8px base unit)
5. Content reads like it was written for the specific business (not "[Business Name] serving you")
6. Responsive breakpoints produce clean layouts (no overflow, no clipping)

#### Scenario: Generated site reads as intentional
- **GIVEN** a generated site for "A cozy Italian trattoria in Brooklyn"
- **WHEN** a human reviews the output
- **THEN** they don't see generic filler like "Quality / Service / Value" in the features section
- **AND** the content mentions Italian dining, Brooklyn, trattoria atmosphere
- **AND** the visual identity feels warm and inviting (not corporate-blue)

#### Scenario: Generated site is responsive
- **GIVEN** a generated site
- **WHEN** viewed at 375px, 768px, and 1440px widths
- **THEN** no content overflows its container
- **AND** no text is clipped or truncated
- **AND** the layout adapts appropriately (stacking on mobile, expanding on desktop)

### Export Quality (Portability)

The export experience MUST produce a self-contained, portable artifact:

1. Exported HTML starts with `<!DOCTYPE html>` and ends with `</html>`
2. No references to Valoric servers (except CDN links)
3. No workspace/user identifiers embedded
4. All user content is HTML-escaped
5. The file downloads with a meaningful filename derived from the business name
6. The exported site renders identically whether opened locally or hosted anywhere

#### Scenario: Export produces a portable site
- **GIVEN** a user exports a site
- **WHEN** they open the HTML file on their local machine (no internet)
- **THEN** the site renders correctly (CDN dependencies fail gracefully)
- **AND** there are no broken image references to Valoric servers
- **AND** no Valoric metadata, workspace IDs, or user data is present

### Pricing Clarity (Transparency)

The pricing page MUST eliminate doubt:

1. Starting price is stated (not "from $X" — the actual Starter price)
2. All tiers show what's included in a comparison table
3. The difference between tiers is stated in terms of volume (sites), not quality
4. No feature within a site is gated by tier — a Starter site looks as good as an Agency site
5. "3 free generations" is stated without requiring signup to discover it

#### Scenario: Pricing is transparent
- **GIVEN** a visitor considering Valoric
- **WHEN** they view the pricing page
- **THEN** they see exactly what each tier includes
- **AND** they understand that output quality is the same across tiers
- **AND** they know they can try 3 generations before paying

### Onboarding (First Experience)

The first session MUST produce a result:

1. A new user can generate a site without creating an account
2. The first generation happens within 60 seconds of landing
3. The user is prompted to save (not forced) after seeing the result
4. Account creation is positioned as "save your work" not "pay to continue"
5. The user never hits a paywall before seeing what the product can do

#### Scenario: Unauthenticated user generates a site
- **GIVEN** a visitor who hasn't created an account
- **WHEN** they describe a business and click Generate
- **THEN** they see a full site preview
- **AND** they can tweak parameters and see live updates
- **AND** they are NOT asked to pay before seeing the result
- **AND** saving to a workspace prompts account creation

## Scenarios

### Scenario: Freelance web generalist evaluates Valoric
- **GIVEN** a freelance developer who builds 4 sites/month
- **WHEN** they visit the landing page and browse recipes
- **THEN** they see at least one recipe that matches their current client's business type
- **AND** they can generate a preview in under 30 seconds
- **AND** they understand the Pro tier ($29/mo, 25 sites) replaces their current workflow

### Scenario: Agency evaluates Valoric for team use
- **GIVEN** a 5-person agency
- **WHEN** they view the pricing page
- **THEN** they see the Agency tier ($79/mo, unlimited sites, white-label)
- **AND** they understand that white-label means the export has no Valoric branding
- **AND** they can see how recipes provide consistency across junior designers

### Scenario: Developer generates a site for a side project
- **GIVEN** a backend developer launching an open-source tool
- **WHEN** they describe the project in Valoric
- **THEN** they get a credible landing page in under a minute
- **AND** they can export the HTML and deploy to GitHub Pages
- **AND** they never need to understand what a "div" is

### Scenario: Valoric is compared to Webflow
- **GIVEN** a user who currently uses Webflow
- **WHEN** they compare Valoric's output to their Webflow sites
- **THEN** Valoric's output is comparable in visual quality
- **AND** Valoric's output is superior in load time (static HTML vs JS bundle)
- **AND** Valoric's output is superior in portability (any host vs Webflow hosting)

### Scenario: Valoric is compared to Durable
- **GIVEN** a user who tried an AI website builder
- **WHEN** they compare Valoric's output to the AI builder's output
- **THEN** Valoric's output is more design-intentional (not generic)
- **AND** Valoric gives them parameter control (not just "regenerate until you like it")
- **AND** Valoric's output is deterministic (same prompt = same output, every time)
