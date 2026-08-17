## ADDED Requirements

### Requirement: Recipe catalog
The system SHALL expose immutable recipes with stable ids, names, tags, module order, theme defaults, and preview metadata.

#### Scenario: List starter recipes
- **WHEN** an unauthenticated visitor opens the recipe catalog
- **THEN** at least three recipes SHALL be listed with names, tags, and previewable compositions

#### Scenario: Fork recipe
- **WHEN** a user selects a recipe for editing
- **THEN** the system SHALL create a project document without mutating catalog data

### Requirement: Module contracts
The system SHALL validate every module by type, variant, id, and props before rendering.

#### Scenario: Unknown module rejected
- **WHEN** a document contains an unknown module type
- **THEN** validation SHALL return a field-specific error and rendering SHALL not execute it

#### Scenario: Ordered composition
- **WHEN** a document contains modules in a defined order
- **THEN** the rendered sections SHALL appear in that order

### Requirement: Deterministic render
The renderer SHALL produce identical HTML for identical validated documents.

#### Scenario: Repeat render
- **WHEN** the same recipe document is rendered twice
- **THEN** output SHALL be byte-for-byte identical and contain no runtime timestamp or random id
