## ADDED Requirements

### Requirement: Structured patch
Manual edits and remix actions SHALL produce a patch containing an operation, target module id/path, and validated value.

#### Scenario: Edit headline
- **WHEN** a user changes a hero headline
- **THEN** only the target headline SHALL change in the next document

#### Scenario: Invalid patch
- **WHEN** a patch targets an unknown path or exceeds field constraints
- **THEN** it SHALL be rejected without changing the current document

### Requirement: Undo
The studio SHALL support undo for each applied patch in the current editing session.

#### Scenario: Undo remix
- **WHEN** a user applies a remix and selects undo
- **THEN** the previous document SHALL be restored exactly

### Requirement: Seeded variants
The system SHALL derive remix variants from a stable seed and target module.

#### Scenario: Same seed
- **WHEN** the same module and seed are remixed twice
- **THEN** the resulting module data SHALL be identical
