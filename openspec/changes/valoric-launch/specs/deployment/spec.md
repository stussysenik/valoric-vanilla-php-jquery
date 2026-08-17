## ADDED Requirements

### Requirement: Repeatable deployment
The application SHALL have a documented deployment command sequence for dependency install, schema initialization/migration, cache preparation, and process startup.

### Requirement: Environment separation
Test and production environments SHALL use separate databases, Stripe accounts/keys, webhook secrets, and provider credentials.

### Requirement: Smoke verification
After deployment, a smoke check SHALL verify landing page, registration, login, recipe preview, save/reopen, test-mode checkout, webhook receipt, export, and publication.

### Requirement: Rollback
The deployment procedure SHALL document application rollback and database restore boundaries. No rollback step may destroy the current database without a verified backup.

### Requirement: Launch readiness
Production launch SHALL be blocked until lint, tests, security checks, visual review at two widths, test-mode billing, and backup restore verification pass.
