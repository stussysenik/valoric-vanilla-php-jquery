## ADDED Requirements

### Requirement: Grammar tests
The test suite SHALL cover all Grammar class methods: params, archetypes, palettes, tones, validate, applyDefaults.

#### Scenario: Validate valid params
- **WHEN** valid params are passed to validate()
- **THEN** zero errors SHALL be returned

#### Scenario: Validate invalid params
- **WHEN** params with an invalid enum are passed
- **THEN** errors SHALL include that field

#### Scenario: Apply archetype defaults
- **WHEN** applyDefaults is called with archetype "restaurant"
- **THEN** the returned params SHALL include restaurant defaults

### Requirement: Generator tests
The test suite SHALL cover SiteGenerator render output for all section types and palette/tone combinations.

#### Scenario: Render all palettes
- **WHEN** generator renders with each of the 5 palettes
- **THEN** the output SHALL contain valid HTML with the correct color classes

#### Scenario: Render all sections
- **WHEN** generator renders each section type individually
- **THEN** each SHALL produce non-empty HTML

#### Scenario: Deterministic output
- **WHEN** generator renders twice with same params
- **THEN** outputs SHALL be identical

### Requirement: Layout engine tests
The test suite SHALL verify grid output, responsive classes, and HTML escaping.

#### Scenario: XSS prevention
- **WHEN** params contain HTML tags in business name
- **THEN** the output SHALL contain escaped entities

#### Scenario: Section ordering
- **WHEN** sections are specified in order
- **THEN** they SHALL appear in that order in the output

### Requirement: API tests
The test suite SHALL cover the api.php endpoints: generate, refine, render.

#### Scenario: Generate endpoint
- **WHEN** POST to api.php with action=generate and valid prompt
- **THEN** response SHALL contain params and html

#### Scenario: Render endpoint
- **WHEN** POST to api.php with action=render and valid params
- **THEN** response SHALL contain html

#### Scenario: Invalid action
- **WHEN** POST with unknown action
- **THEN** response SHALL contain error

### Requirement: Test runner
The test suite SHALL be runnable via `composer test` and SHALL exit with code 0 on success.

#### Scenario: Run all tests
- **WHEN** `composer test` is executed
- **THEN** all tests SHALL pass and exit code SHALL be 0
