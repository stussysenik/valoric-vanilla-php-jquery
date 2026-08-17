## ADDED Requirements

### Requirement: AI patch boundary
AI providers SHALL return structured patch proposals, never trusted HTML, CSS, SQL, or executable code.

#### Scenario: Focused request
- **WHEN** a user asks “make the hero more premium”
- **THEN** the system SHALL request a patch against the known recipe/module schema

#### Scenario: Invalid provider output
- **WHEN** provider output is malformed or targets an unknown field
- **THEN** the system SHALL reject it, preserve the current document, and show a recoverable error

### Requirement: Preview before apply
AI proposals SHALL be previewed before they mutate the project document.

#### Scenario: Accept proposal
- **WHEN** a user accepts a valid proposal
- **THEN** the patch engine SHALL apply it and make it undoable

#### Scenario: Cancel proposal
- **WHEN** a user dismisses a proposal
- **THEN** the project document SHALL remain unchanged

### Requirement: Provider fallback
The system SHALL provide a deterministic local fallback for supported remix intents when no provider key is configured.

#### Scenario: No API key
- **WHEN** a user requests a supported local remix without an API key
- **THEN** the system SHALL return a valid deterministic proposal and label it as local
