## ADDED Requirements

### Requirement: Secret handling
Production secrets SHALL be supplied through deployment secret configuration, excluded from version control, and redacted from logs and responses.

#### Scenario: Missing production secret
- **WHEN** a required production secret is absent
- **THEN** startup or health checks SHALL fail clearly without printing the secret value

### Requirement: Request protection
Auth, generation, AI, export, and webhook endpoints SHALL have input validation, bounded payloads, rate limits appropriate to their risk, and structured error responses.

### Requirement: Headers
Production responses SHALL include HTTPS, secure cookie attributes, clickjacking protection, MIME sniffing protection, and a restrictive Content-Security-Policy appropriate to loaded assets and Stripe Checkout/Portal redirects.

### Requirement: Data recovery
The deployment SHALL provide an automated SQLite backup and a documented restore verification.

### Requirement: Health and observability
The system SHALL expose an authenticated or non-sensitive health check and structured logs with request correlation ids, event type, latency, and outcome.

#### Scenario: Dependency failure
- **WHEN** SQLite or a required provider is unavailable
- **THEN** the health check SHALL report degraded status and user-facing requests SHALL return a recoverable error
