## ADDED Requirements

### Requirement: Parameter validation
The grammar system SHALL validate all input parameters against the lexicon schema. Invalid params SHALL return descriptive errors.

#### Scenario: Valid params pass
- **WHEN** all params match their schema types and constraints
- **THEN** validate SHALL return an empty errors array

#### Scenario: String too long rejected
- **WHEN** business name exceeds 60 characters
- **THEN** validate SHALL return an error for the business field

#### Scenario: Invalid enum rejected
- **WHEN** palette is "neon"
- **THEN** validate SHALL return an error listing valid options

#### Scenario: Invalid array item rejected
- **WHEN** sections contains "invalid_section"
- **THEN** validate SHALL return an error for that section item

### Requirement: Email validation
The grammar SHALL validate email format using a pattern check.

#### Scenario: Valid email accepted
- **WHEN** email is "user@example.com"
- **THEN** validate SHALL pass

#### Scenario: Invalid email rejected
- **WHEN** email is "not-an-email"
- **THEN** validate SHALL return an error

### Requirement: Archetype defaults
The grammar SHALL apply archetype-specific defaults for sections, hero, tone, and CTA when those fields are not provided.

#### Scenario: Restaurant archetype defaults
- **WHEN** archetype is `restaurant` and sections/hero/tone/cta are empty
- **THEN** defaults SHALL be: sections=["about","menu","gallery","hours","contact"], hero="image", tone="friendly", cta="Reserve a Table"

#### Scenario: Unknown archetype ignored
- **WHEN** archetype is not recognized
- **THEN** applyDefaults SHALL return params unchanged

### Requirement: Lexicon completeness
The grammar SHALL expose the full lexicon schema for API consumers and LLM prompts.

#### Scenario: Lexicon accessible
- **WHEN** params() is called
- **THEN** it SHALL return all lexicon entries with type, domain, and description

### Requirement: Type enforcement
The grammar SHALL enforce `type: string`, `type: enum`, and `type: array` constraints strictly.

#### Scenario: Enum type check
- **WHEN** a value for an enum field is not in the domain list
- **THEN** validate SHALL reject it

#### Scenario: Array items checked
- **WHEN** an array field contains items not in the domain
- **THEN** validate SHALL reject the offending items
