## ADDED Requirements

### Requirement: Organization workspaces
The system SHALL support an organization/workspace boundary that owns projects, members, entitlements, publications, and audit events.

#### Scenario: Workspace isolation
- **WHEN** a member requests a resource from another workspace
- **THEN** the API SHALL return no resource data and SHALL record no unauthorized mutation

### Requirement: Roles and permissions
The system SHALL support owner, admin, editor, and viewer roles with explicit permissions for billing, membership, project editing, publishing, export, and deletion.

#### Scenario: Viewer restriction
- **WHEN** a viewer attempts to publish or delete a project
- **THEN** the action SHALL be rejected and the project SHALL remain unchanged

#### Scenario: Admin invitation
- **WHEN** an owner or admin invites a member
- **THEN** the invitation SHALL be scoped to the workspace, expire, and be revocable

### Requirement: Seat and plan enforcement
Seat counts, project limits, AI limits, export limits, and publishing limits SHALL be evaluated by the entitlement service for the workspace.

#### Scenario: Seat limit
- **WHEN** an invitation would exceed the workspace seat entitlement
- **THEN** the invitation SHALL be blocked with an upgrade path

### Requirement: Audit trail
The system SHALL append audit events for authentication, membership, role, project, publication, export, AI, billing, and entitlement actions.

#### Scenario: Audit event
- **WHEN** an admin changes a member role
- **THEN** an append-only event SHALL record actor, workspace, target, action, timestamp, request id, and outcome

### Requirement: Data lifecycle
Workspace owners SHALL be able to export workspace data and request account/workspace deletion subject to a documented retention policy.

#### Scenario: Deletion request
- **WHEN** an owner confirms deletion
- **THEN** the system SHALL revoke access, enqueue deletion, preserve only legally required records, and show status

### Requirement: Enterprise extension seams
The workspace model SHALL leave provider-neutral seams for SSO/SAML, SCIM provisioning, custom retention, procurement metadata, and support escalation without implementing those integrations in the launch slice.
