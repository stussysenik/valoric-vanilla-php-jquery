## ADDED Requirements

### Requirement: Account lifecycle
The system SHALL support registration, login, logout, session expiry, and authenticated current-user lookup.

#### Scenario: Register
- **WHEN** a user submits a valid unique email and password
- **THEN** the system SHALL create a bcrypt/Argon2id password hash and authenticated session

#### Scenario: Duplicate email
- **WHEN** a user submits an existing email
- **THEN** registration SHALL fail without revealing password or account details

#### Scenario: Expired session
- **WHEN** a session exceeds the configured lifetime
- **THEN** protected requests SHALL require login again

### Requirement: Workspace authorization
Every project read, write, delete, export, and publication action SHALL be scoped to the authenticated owner/workspace.

#### Scenario: Cross-user access
- **WHEN** user A requests user B’s project id
- **THEN** the system SHALL return not-found or forbidden without project data

### Requirement: CSRF protection
State-changing browser requests SHALL require a valid CSRF token and same-site session cookie.

#### Scenario: Missing token
- **WHEN** a state-changing request has no valid CSRF token
- **THEN** the server SHALL reject it without performing the action

### Requirement: Project lifecycle
Users SHALL be able to create, save, reopen, rename, and delete owned projects.

#### Scenario: Save and reopen
- **WHEN** a user saves a project and later opens it
- **THEN** the same validated document SHALL be restored
