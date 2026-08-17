## ADDED Requirements

### Requirement: Export
Users with the required entitlement SHALL be able to download a rendered HTML artifact from an owned project.

#### Scenario: Export site
- **WHEN** a user selects export
- **THEN** the system SHALL render the latest validated document and return a downloadable HTML file

### Requirement: Publication snapshot
Publishing SHALL create an immutable rendered snapshot with project id, document version, created time, and public identifier.

#### Scenario: Publish
- **WHEN** an entitled user publishes a project
- **THEN** the public route SHALL serve the snapshot without exposing workspace or editor data

#### Scenario: Unpublish
- **WHEN** the owner unpublishes a publication
- **THEN** the public route SHALL stop serving it while the project remains intact

### Requirement: Responsive output
Published and exported sites SHALL include viewport metadata, responsive layout rules, accessible headings, focusable controls, and escaped user content.
