## ADDED Requirements

### Requirement: View routing
The studio SHALL support client-side routing between views: Dashboard, Projects, Editor, Settings, Login, Register.

#### Scenario: Navigate to dashboard
- **WHEN** user clicks "Dashboard" or visits `#/dashboard`
- **THEN** the dashboard view SHALL be displayed

#### Scenario: Navigate to editor
- **WHEN** user clicks a project or "New Site"
- **THEN** the editor view SHALL be displayed

#### Scenario: Direct URL access
- **WHEN** user visits `#/projects` directly
- **THEN** the projects view SHALL render without requiring navigation from dashboard

### Requirement: Navigation bar
The studio SHALL display a persistent top navigation bar with links to all primary views, user info, and logout.

#### Scenario: Authenticated nav
- **WHEN** user is logged in
- **THEN** nav SHALL show Dashboard, Projects, Settings, and user email with Logout

#### Scenario: Unauthenticated nav
- **WHEN** user is not logged in
- **THEN** nav SHALL show only Login and Register links

### Requirement: Dashboard view
The dashboard SHALL show the user's sites, a "Create New Site" CTA, and usage stats.

#### Scenario: Empty state
- **WHEN** user has no sites
- **THEN** dashboard SHALL show empty state with "Create your first site" prompt

#### Scenario: Site list
- **WHEN** user has 3 sites
- **THEN** dashboard SHALL show all 3 with name, date, and "Edit" button

### Requirement: Projects view
The projects view SHALL list all user sites with search, sort, and delete capabilities.

#### Scenario: Search filters
- **WHEN** user types in search box
- **THEN** the list SHALL filter to matching site names

#### Scenario: Delete site
- **WHEN** user clicks delete and confirms
- **THEN** the site SHALL be removed from the list and database

### Requirement: Settings view
The settings view SHALL allow managing API key, provider, and subscription.

#### Scenario: API key management
- **WHEN** user saves a new API key
- **THEN** it SHALL be stored in localStorage and used for subsequent requests

#### Scenario: Subscription display
- **WHEN** user has an active subscription
- **THEN** settings SHALL show current plan and "Manage Billing" link

### Requirement: Auth views
The studio SHALL provide login and register forms with validation.

#### Scenario: Successful login
- **WHEN** user submits valid credentials
- **THEN** they SHALL be redirected to dashboard with an active session

#### Scenario: Failed login
- **WHEN** user submits invalid credentials
- **THEN** an error message SHALL be displayed without redirect
