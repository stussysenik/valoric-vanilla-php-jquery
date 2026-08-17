## ADDED Requirements

### Requirement: Recipe-first navigation
The studio SHALL make Catalog, New Project, Projects, and Billing discoverable with a persistent authenticated navigation state.

#### Scenario: Empty workspace
- **WHEN** an authenticated user has no projects
- **THEN** the dashboard SHALL prioritize browsing a recipe and creating the first project

### Requirement: Editor states
The editor SHALL show loading, empty, error, saved, unsaved, and preview states for the active project.

#### Scenario: Unsaved changes
- **WHEN** a patch is applied locally
- **THEN** the editor SHALL show an unsaved indicator and offer save/revert

### Requirement: Responsive and accessible interaction
The studio SHALL work at narrow and wide target widths, preserve visible focus, provide keyboard access to primary actions, and respect reduced-motion preferences.

### Requirement: Safe user feedback
Errors SHALL explain the next action without exposing stack traces, secrets, provider payloads, or database details.
