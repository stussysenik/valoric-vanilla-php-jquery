## ADDED Requirements

### Requirement: Deterministic rendering
The layout engine SHALL produce identical HTML output for identical input parameters. No randomness, no timestamps, no UUIDs in rendered output.

#### Scenario: Same params produce same HTML
- **WHEN** the generator is called twice with identical params
- **THEN** both outputs SHALL be byte-for-byte identical

#### Scenario: Different params produce different HTML
- **WHEN** the generator is called with different business names
- **THEN** the outputs SHALL differ

### Requirement: Grid system
The layout engine SHALL support a 12-column responsive grid with breakpoints for mobile (<768px), tablet (768-1024px), and desktop (>1024px).

#### Scenario: Three-column desktop layout
- **WHEN** a section uses `columns: 3` on desktop
- **THEN** the output SHALL contain 3 equal-width columns at >1024px

#### Scenario: Single-column mobile layout
- **WHEN** a section uses `columns: 3` on mobile
- **THEN** the output SHALL stack to 1 column at <768px

### Requirement: Section composition
The layout engine SHALL render sections in the order specified by the `sections` array. Each section type maps to a deterministic template.

#### Scenario: Ordered sections
- **WHEN** params contain `sections: ["about", "features", "contact"]`
- **THEN** the output SHALL contain about before features before contact

#### Scenario: Unknown section skipped
- **WHEN** params contain an unknown section name
- **THEN** the engine SHALL skip it without error

### Requirement: Spacing tokens
The layout engine SHALL apply spacing based on the tone's `spacing_density` value (1-5), mapping to Tachyons padding classes `pv1` through `pv5`.

#### Scenario: Minimal tone spacing
- **WHEN** tone is `minimal` (density 5)
- **THEN** sections SHALL use `pv5` (largest spacing)

#### Scenario: Professional tone spacing
- **WHEN** tone is `professional` (density 3)
- **THEN** sections SHALL use `pv3` spacing

### Requirement: Palette application
The layout engine SHALL map palette names to Tachyons color classes. All 5 palettes (ocean, forest, sunset, mono, earth) SHALL produce valid color output.

#### Scenario: Ocean palette
- **WHEN** palette is `ocean`
- **THEN** primary elements SHALL use `dark-blue` class

#### Scenario: Invalid palette fallback
- **WHEN** palette is not recognized
- **THEN** the engine SHALL fall back to `mono`

### Requirement: Hero rendering
The layout engine SHALL support three hero styles: `gradient` (CSS gradient), `solid` (flat color), `image` (placeholder).

#### Scenario: Gradient hero
- **WHEN** hero is `gradient`
- **THEN** the hero SHALL contain a CSS gradient background

#### Scenario: Solid hero
- **WHEN** hero is `solid`
- **THEN** the hero SHALL use a flat `bg-{primary}` class

### Requirement: HTML escaping
The layout engine SHALL escape all user-provided strings through `htmlspecialchars()` to prevent XSS.

#### Scenario: Script injection attempt
- **WHEN** business name contains `<script>alert(1)</script>`
- **THEN** the output SHALL contain the escaped string, not executable markup
