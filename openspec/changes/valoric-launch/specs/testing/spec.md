## ADDED Requirements

### Requirement: Domain tests
Tests SHALL cover recipe validation, patch application/revert, deterministic rendering, entitlement decisions, ownership checks, and webhook state transitions.

### Requirement: Integration tests
Tests SHALL cover register → login → fork recipe → save → reopen → export and checkout webhook → entitlement → gated action.

### Requirement: Security tests
Tests SHALL cover XSS escaping, CSRF rejection, cross-workspace access rejection, malformed AI patch rejection, webhook signature rejection, and secret redaction.

### Requirement: Visual review fixtures
Each starter recipe SHALL have a deterministic fixture reviewed at narrow and wide widths for hierarchy, contrast, responsive behavior, and realistic content.

### Requirement: Test command
The full suite SHALL run through the repository's documented test commands and return a non-zero status on failure.
