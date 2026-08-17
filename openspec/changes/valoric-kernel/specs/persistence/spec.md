## ADDED Requirements

### Requirement: User storage
The persistence layer SHALL store user accounts with email, password hash, and creation timestamp in SQLite.

#### Scenario: Create user
- **WHEN** a new user registers with email and password
- **THEN** the user SHALL be stored with a bcrypt hashed password

#### Scenario: Unique emails
- **WHEN** a duplicate email is registered
- **THEN** the system SHALL reject with "email already exists"

### Requirement: Session management
The persistence layer SHALL create and validate PHP sessions tied to user accounts.

#### Scenario: Login creates session
- **WHEN** user logs in successfully
- **THEN** a session SHALL be created with user_id

#### Scenario: Session expires
- **WHEN** session is older than 7 days
- **THEN** the user SHALL be required to log in again

### Requirement: Project storage
The persistence layer SHALL store sites/projects belonging to users, with params JSON, generated HTML, and timestamps.

#### Scenario: Save project
- **WHEN** user saves a project
- **THEN** it SHALL be stored with user_id, name, params, and html

#### Scenario: Load user projects
- **WHEN** user views their projects
- **THEN** only their own projects SHALL be returned

#### Scenario: Update project
- **WHEN** user edits and saves an existing project
- **THEN** the existing record SHALL be updated, not duplicated

#### Scenario: Delete project
- **WHEN** user deletes a project
- **THEN** the record SHALL be removed from the database

### Requirement: Database initialization
The persistence layer SHALL auto-create the SQLite schema on first run if it does not exist.

#### Scenario: First run
- **WHEN** the database file does not exist
- **THEN** it SHALL be created with the full schema

#### Scenario: Subsequent runs
- **WHEN** the database already exists
- **THEN** no schema changes SHALL be applied

### Requirement: Tier limits
The persistence layer SHALL enforce project count limits based on subscription tier.

#### Scenario: Starter tier limit
- **WHEN** user is on Starter tier (3 sites max) and tries to create a 4th
- **THEN** the system SHALL reject with "upgrade to add more sites"

#### Scenario: Pro tier limit
- **WHEN** user is on Pro tier (25 sites max)
- **THEN** they SHALL be able to create up to 25 sites
