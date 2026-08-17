## ADDED Requirements

### Requirement: Single browser entrypoint
The studio SHALL load one browser entrypoint at `public/assets/app.js`.

#### Scenario: Application boot
- **WHEN** the studio page loads
- **THEN** one app entrypoint SHALL initialize routing, state, API bindings, and view rendering without a second application bundle

### Requirement: Internal separation
The single entrypoint SHALL keep API calls, state transitions, pure document operations, routing, and DOM rendering in named sections with one-way data flow.

#### Scenario: Pure patch operation
- **WHEN** a document patch function receives a document and patch
- **THEN** it SHALL return a new document and leave the input unchanged

### Requirement: Utility styling
The frontend SHALL use generated UnoCSS utilities with `presetWind3` and a local Tachyons-compatible shortcut layer as its only utility styling system.

#### Scenario: Utility generation
- **WHEN** the documented CSS generation command runs
- **THEN** it SHALL scan the PHP/JS templates and produce the CSS artifact consumed by the PHP app

#### Scenario: No utility drift
- **WHEN** a UI change is implemented
- **THEN** it SHALL use existing tokens/utilities or add a documented shortcut instead of introducing a second utility framework

### Requirement: Browser states
The app SHALL render loading, empty, error, saved, unsaved, and success states without exposing provider, SQL, or secret details.
