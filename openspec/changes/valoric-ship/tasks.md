# Implementation Tasks — Valoric Ship

Ordered by dependency. Each item is one commit. Each commit is reversible and independently testable.

## Phase 1: Recipe Kernel (foundation)

### Task 1.1: Recipe Catalog Data Layer
**Spec:** `recipe-kernel` § Recipe Catalog, § Recipe

- [ ] Create `RecipeCatalog` class with immutable recipe storage
- [ ] Load recipes from `grammar.json` (refactor existing `Grammar` class)
- [ ] Implement `list()` — returns catalog metadata (id, name, tags, description, preview_url)
- [ ] Implement `get(id)` — returns full recipe with document
- [ ] Implement `fork(id)` — creates a new Document from recipe template with fresh module ids
- [ ] Add `RecipeCatalogTest` covering: list, get, fork, not-found, id regeneration
- [ ] Ensure backward compatibility: existing `Grammar` class still works

**Acceptance:** A new recipe can be forked into a document. Module ids in the fork are fresh. Original recipe is unchanged.

### Task 1.2: Document Validation Engine
**Spec:** `recipe-kernel` § Validation Rules

- [ ] Create `DocumentValidator` class implementing all 16 error codes
- [ ] Implement `validate(document): ValidationResult`
- [ ] Return ALL errors, not just the first one
- [ ] Validate module uniqueness, ordering constraints, prop constraints
- [ ] Add `DocumentValidatorTest` covering every error code with at least one scenario
- [ ] Integrate validation into existing `SiteGenerator.render()` — reject invalid documents

**Acceptance:** Every validation error in the spec has a test. Invalid documents are caught before rendering.

### Task 1.3: Deterministic Render Guarantees
**Spec:** `recipe-kernel` § Deterministic Render

- [ ] Audit `SiteGenerator` for any non-deterministic output (timestamps, random values)
- [ ] Ensure footer copyright year is the only allowed dynamic value (date('Y'))
- [ ] Add `SiteGeneratorDeterminismTest` — render the same document 100 times, assert byte-identical
- [ ] Ensure module ids from the document appear in the HTML (no runtime id generation)

**Acceptance:** 100 renders of the same document produce identical byte output.

## Phase 2: Patch Engine (editing)

### Task 2.1: Patch Schema and Application
**Spec:** `patch-engine` § Type Contracts, § Apply Patch

- [ ] Create `PatchEngine` class
- [ ] Define `Patch` type with all 6 operations
- [ ] Implement `applyPatch(document, patch): PatchResult`
- [ ] Each operation produces a NEW document (no mutation)
- [ ] Result is validated — invalid result rejects the patch
- [ ] Version increments on every successful patch
- [ ] Patch IDs are generated (format: `patch-` + 12 chars)
- [ ] Add `PatchEngineTest` covering every operation and every error code

**Acceptance:** All 6 patch operations work. Invalid patches are rejected. Documents are never mutated in place.

### Task 2.2: Undo/Redo Stack
**Spec:** `patch-engine` § Reverse Patch, § Redo

- [ ] Implement `UndoStack` with max 50 entries
- [ ] Generate reverse patches for every operation
- [ ] Implement `undo(document, stack): Document`
- [ ] Implement `redo(document, stack): Document`
- [ ] New patch clears redo stack
- [ ] Add `UndoRedoTest` covering: undo, redo, stack overflow, redo invalidation

**Acceptance:** Apply → undo → redo produces the same final document. Stack caps at 50.

### Task 2.3: Version Conflict Detection
**Spec:** `patch-engine` § Scenario: Version conflict

- [ ] Add optional `expected_version` to `Patch`
- [ ] If provided and doesn't match, reject with `PATCH_VERSION_CONFLICT`
- [ ] AI-generated patches include the version they were generated against
- [ ] Manual edits from UI always use current version

**Acceptance:** Stale patches (generated against an old document version) are rejected.

## Phase 3: Workspace & Auth (hardening)

### Task 3.1: CSRF Protection
**Spec:** `workspace-auth` § CSRF Contract

- [ ] Generate CSRF token on login/register (format: `csrf-` + 32 chars)
- [ ] Store token in session, return in JSON body
- [ ] Validate `X-Csrf-Token` header on all state-changing requests
- [ ] Rotate CSRF token after every successful state change
- [ ] Reject with `AUTH_CSRF_INVALID` (HTTP 403) on mismatch
- [ ] Exempt `login` and `register` from CSRF check
- [ ] Add `CsrfTest` covering: valid token, missing token, wrong token, rotation

**Acceptance:** State-changing requests without valid CSRF are rejected. Token rotates after each change.

### Task 3.2: Rate Limiting
**Spec:** `workspace-auth` § Rate Limit Rules

- [ ] Create `RateLimiter` class with file-based storage (SQLite table)
- [ ] Implement sliding window counter
- [ ] Configure all 9 rate limit rules from the spec
- [ ] Return HTTP 429 with `Retry-After` header when exceeded
- [ ] Fail open if rate limit storage is unavailable (log warning)
- [ ] Add `RateLimiterTest` covering: allow, block, window reset, fail-open

**Acceptance:** All 9 rate limit rules are enforced. Exceeding returns 429. Storage failure doesn't break the app.

### Task 3.3: Session Hardening
**Spec:** `workspace-auth` § Session Contract

- [ ] Set session cookie with: `HttpOnly`, `Secure`, `SameSite=Lax`, `Path=/`
- [ ] Implement idle timeout (2 hours) and hard expiry (30 days)
- [ ] Store `ip_hash` and `user_agent_hash` in session record
- [ ] Update `last_activity_at` on every authenticated request
- [ ] On session expiry: return `AUTH_SESSION_EXPIRED` (HTTP 401)
- [ ] On logout: destroy session, clear cookie
- [ ] Add `SessionTest` covering: creation, expiry, idle timeout, destruction

**Acceptance:** Sessions expire correctly. Cookies are secure. Activity timestamps update.

### Task 3.4: Ownership Enforcement
**Spec:** `workspace-auth` § Ownership Contract

- [ ] Every project operation asserts `session.workspace_id == resource.workspace_id`
- [ ] Cross-workspace access returns HTTP 404 (not 403)
- [ ] Response is identical to "resource doesn't exist"
- [ ] Add `OwnershipTest` covering: same workspace, different workspace, not-found equivalence

**Acceptance:** Cross-workspace access returns the same response as "not found."

## Phase 4: Billing & Entitlements (monetization)

### Task 4.1: Entitlement Service
**Spec:** `billing-entitlements` § Plan Entitlement Checks

- [ ] Create `EntitlementService` class
- [ ] Implement `check(workspace, action): EntitlementDecision`
- [ ] Define all 5 gated actions and their checks
- [ ] Free tier implicit limits
- [ ] Status-based access levels (active, past_due, canceled, unpaid, none)
- [ ] Add `EntitlementTest` covering: free tier limits, plan upgrades, status downgrades

**Acceptance:** Every gated action checks entitlements. Denied actions include upgrade path.

### Task 4.2: Stripe Checkout Integration
**Spec:** `billing-entitlements` § Stripe Checkout

- [ ] Integrate `EntitlementService` with existing `Billing` class
- [ ] Validate plan exists before creating checkout
- [ ] Prevent duplicate subscriptions to the same plan
- [ ] Return `{ url: <checkout_url> }` without activating entitlement
- [ ] Add `CheckoutTest` covering: valid plan, invalid plan, duplicate prevention

**Acceptance:** Checkout session is created. Entitlement is NOT activated by the redirect.

### Task 4.3: Webhook Processing
**Spec:** `billing-entitlements` § Webhook Processing

- [ ] Verify Stripe webhook signature (reject invalid with HTTP 400)
- [ ] Store processed event ids (idempotency)
- [ ] Handle all 5 event types from the spec
- [ ] Grace period on payment failure
- [ ] Duplicate events return 200 without reprocessing
- [ ] Add `WebhookTest` covering: signature verification, idempotency, all event types

**Acceptance:** Webhooks are verified, processed, and idempotent. Entitlements activate only after verified webhook.

## Phase 5: Publishing & Export (delivery)

### Task 5.1: Export with Headers
**Spec:** `publishing-export` § Export

- [ ] Verify ownership before export
- ] Check entitlement and limit
- [ ] Render document to HTML
- [ ] Return with security headers and Content-Disposition
- [ ] Generate safe filename from project name
- [ ] Increment export counter
- [ ] Add `ExportTest` covering: success, limit reached, ownership, filename generation

**Acceptance:** Export produces downloadable HTML with correct headers. Counters track usage.

### Task 5.2: Publication System
**Spec:** `publishing-export` § Publish, § Unpublish, § Republish, § Replace

- [ ] Create `Publication` model and repository
- [ ] Generate unique slugs
- [ ] Create immutable HTML snapshot on publish
- [ ] Handle slug conflicts with suffix
- [ ] Add `PublicationTest` covering: publish, unpublish, republish, replace, slug generation

**Acceptance:** Publishing creates immutable snapshots. Unpublishing stops public access.

### Task 5.3: Public Route Isolation
**Spec:** `publishing-export` § Public Route, § Security Headers

- [ ] Create `/p/{slug}` route
- [ ] Serve published HTML with published-site headers
- [ ] Return 404 for unpublished/non-existent
- [ ] Verify NO workspace/user/editor data leaks
- [ ] Add restrictive CSP for public pages
- [ ] Add `PublicRouteTest` covering: published, unpublished, header check, data isolation

**Acceptance:** Public pages serve content without leaking any internal data. Headers are correct.

### Task 5.4: Security Headers Middleware
**Spec:** `publishing-export` § Security Headers

- [ ] Implement header middleware applied to ALL responses
- [ ] Different CSP for API vs HTML vs public pages
- [ ] `X-Content-Type-Options: nosniff` everywhere
- [ ] `X-Frame-Options: DENY` everywhere
- [ ] `Referrer-Policy: strict-origin-when-cross-origin` everywhere
- [ ] Add `SecurityHeadersTest` covering: API response, HTML response, public page, editor page

**Acceptance:** Every response from the app has correct security headers.

## Phase 6: Deployment & Operations (launch gate)

### Task 6.1: Health Check Endpoint
**Spec:** `deployment-ops` § Health Check Endpoint

- [ ] Create `/api.php?action=health` endpoint
- [ ] Check all 5 components (database, disk_space, grammar_config, session_storage, stripe)
- [ ] Return `healthy`, `degraded`, or `unhealthy`
- [ ] Never expose secrets or internal details
- [ ] 5-second timeout per component
- [ ] Add `HealthCheckTest` covering: all pass, degraded, unhealthy, secret safety

**Acceptance:** Health check accurately reports component status. Safe to expose publicly.

### Task 6.2: Backup and Restore
**Spec:** `deployment-ops` § Backup, § Restore

- [ ] Create backup command (manual + scheduled)
- [ ] SQLite WAL checkpoint before backup
- [ ] SHA-256 checksum
- [ ] Verify backup by opening it
- [ ] Auto-delete backups older than 30 days
- [ ] Restore procedure with restore point
- [ ] Add `BackupTest` covering: backup, verify, restore, expiry

**Acceptance:** Backups are created, verified, and restorable. Old backups are cleaned up.

### Task 6.3: Structured Logging
**Spec:** `deployment-ops` § Logging

- [ ] Create `Logger` class with structured output
- [ ] Every request gets a request_id
- [ ] Log level, event, message, context
- [ ] Automatic secret redaction (regex for keys, tokens, passwords)
- [ ] Add `LoggingTest` covering: format, request correlation, secret redaction

**Acceptance:** Logs are structured, correlated, and never contain secrets.

### Task 6.4: Smoke Test Suite
**Spec:** `deployment-ops` § Deployment Checklist

- [ ] Create `smoke-test.sh` script
- [ ] Automate all 20+ checklist items
- [ ] Exit non-zero on any failure
- [ ] Output clear pass/fail for each item
- [ ] Document how to run before every deploy

**Acceptance:** Running `./smoke-test.sh` verifies the entire application is functional.

## Phase 7: Integration & Polish

### Task 7.1: End-to-End Integration Tests

- [ ] Register → login → fork recipe → apply patch → save → reopen → export
- [ ] Register → login → generate → refine (with mock key) → publish
- [ ] Stripe test-mode checkout → webhook → entitlement → gated action
- [ ] All flows with expired session, invalid CSRF, rate limits
- [ ] Visual review fixtures for all 3 starter recipes

### Task 7.2: Documentation

- [ ] `README.md` — what is Valoric, how to run, how to deploy
- `docs/DEPLOY.md` — deployment procedure, environment variables, checklist
- [ ] `docs/OPERATIONS.md` — backup, restore, monitoring, incident response
- [ ] `docs/BILLING.md` — Stripe setup, plan configuration, webhook testing

### Task 7.3: Final Launch Gate

- [ ] Full PHPUnit suite green (existing + new tests)
- [ ] ESLint + PHPCS green
- [ ] Smoke test passes on staging
- [ ] Visual review at 375px and 1440px
- [ ] All security headers verified
- [ ] All rate limits verified
- [ ] Backup/restore drill completed
- [ ] Deployment rollback tested

---

## Summary

| Phase | Specs | Est. effort | Blocks |
|---|---|---|---|
| 1. Recipe Kernel | recipe-kernel | 2-3 days | Everything |
| 2. Patch Engine | patch-engine | 2-3 days | Phase 4, 5 |
| 3. Workspace & Auth | workspace-auth | 2-3 days | Phase 4, 5 |
| 4. Billing & Entitlements | billing-entitlements | 1-2 days | Phase 5 |
| 5. Publishing & Export | publishing-export | 1-2 days | — |
| 6. Deployment & Ops | deployment-ops | 1-2 days | — |
| 7. Integration & Polish | all | 1-2 days | — |
| **Total** | **6 specs** | **10-16 days** | — |
