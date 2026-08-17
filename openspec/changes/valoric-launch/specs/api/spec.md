## ADDED Requirements

### Requirement: JSON API contract
JSON endpoints SHALL return a stable envelope containing either `data` or a safe `error`, with appropriate HTTP status codes.

#### Scenario: Validation error
- **WHEN** a request has invalid input
- **THEN** the API SHALL return a 4xx status and field-level safe errors

#### Scenario: Unknown action
- **WHEN** a request names an unsupported action
- **THEN** the API SHALL return 404 or 400 without executing a fallback action

### Requirement: Idempotent mutations
Save, publish, checkout initiation, and webhook processing SHALL use idempotency or domain uniqueness where retries can occur.

### Requirement: Server authority
The API SHALL derive user, workspace, entitlement, and ownership from the authenticated server context rather than trusting client-provided ids or plan names.
