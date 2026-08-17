# Spec: Deployment & Operations — Health Checks, Backups, Rollback, Smoke Verification

## Type Contracts

### HealthStatus
```typescript
type HealthStatus = "healthy" | "degraded" | "unhealthy"
```

### HealthCheck
```typescript
type HealthCheck = {
  status: HealthStatus
  version: string                    // app version (from git tag or config)
  timestamp: ISO8601Timestamp
  checks: HealthComponent[]
}
```

### HealthComponent
```typescript
type HealthComponent = {
  name: string
  status: "pass" | "warn" | "fail"
  latency_ms: int & NonNegative
  message: string                    // safe, no internal details
}
```

### Health Components (always checked)

| Component | What it checks | Failure means |
|---|---|---|
| `database` | SQLite connection + simple query | App is non-functional |
| `disk_space` | Writable data dir + free space < 100MB | Backups may fail, uploads may fail |
| `grammar_config` | grammar.json parses + all recipes valid | Site generation broken |
| `session_storage` | Sessions can be read/written | Login broken |
| `stripe` (optional) | Stripe API reachable with configured key | Billing broken |

### BackupRecord
```typescript
type BackupRecord = {
  id: string & { pattern: "^bak-[a-z0-9]{12}$" }
  created_at: ISO8601Timestamp
  size_bytes: int & Positive
  checksum: string & { pattern: "^sha256-[a-f0-64}$" }
  status: "complete" | "failed" | "in_progress"
}
```

### LogLevel
```typescript
type LogLevel = "debug" | "info" | "warn" | "error"
```

### LogEntry
```typescript
type LogEntry = {
  timestamp: ISO8601Timestamp
  level: LogLevel
  request_id: string & { pattern: "^req-[a-z0-9]{12}$" }
  event: string                      // machine-readable event name
  message: string                    // human-readable, no secrets
  context: Record<string, string | number | boolean>  // structured, no PII
}
```

### ErrorCode (Deployment Errors)
```typescript
type DeployErrorCode =
  | "ENV_SECRET_MISSING"            // required secret not set
  | "ENV_SECRET_INVALID"            // secret format invalid
  | "ENV_DB_UNREACHABLE"            // data dir not writable
  | "ENV_VERSION_MISMATCH"          // code vs schema version mismatch
  | "BACKUP_FAILED"                 // backup creation failed
  | "BACKUP_VERIFY_FAILED"          // backup checksum mismatch
  | "RESTORE_FAILED"                // restore from backup failed
  | "RATE_LIMIT_CONFIG_INVALID"     // rate limit values invalid
```

## Behavioral Contracts

### Application Bootstrap (runs on every request in `api.php`)

1. **Load secrets** from `.env` — if `APP_SECRET` is missing in production, fail immediately
2. **Validate environment:**
   - PHP version >= 8.1
   - `data/` directory exists and is writable
   - `grammar.json` exists and parses
   - All recipes in grammar.json pass validation
3. **Initialize database** — if schema is out of date, apply migrations
4. **Start session** — with secure cookie settings
5. **Generate request ID** — `req-` + 12 char alphanumeric
6. **Set security headers** — on every response

If bootstrap fails, the application returns HTTP 500 with a generic message and logs the specific error.

### Health Check Endpoint

```
GET /api.php?action=health
```

Response when healthy:
```json
{
  "status": "healthy",
  "version": "1.0.0",
  "timestamp": "2026-08-17T12:00:00Z",
  "checks": [
    { "name": "database", "status": "pass", "latency_ms": 2, "message": "ok" },
    { "name": "disk_space", "status": "pass", "latency_ms": 1, "message": "1.2GB free" },
    { "name": "grammar_config", "status": "pass", "latency_ms": 3, "message": "3 recipes valid" },
    { "name": "session_storage", "status": "pass", "latency_ms": 1, "message": "ok" }
  ]
}
```

Response when degraded:
```json
{
  "status": "degraded",
  "version": "1.0.0",
  "timestamp": "2026-08-17T12:00:00Z",
  "checks": [
    { "name": "database", "status": "pass", "latency_ms": 2, "message": "ok" },
    { "name": "disk_space", "status": "warn", "latency_ms": 1, "message": "89MB free" },
    { "name": "grammar_config", "status": "pass", "latency_ms": 3, "message": "3 recipes valid" },
    { "name": "session_storage", "status": "pass", "latency_ms": 1, "message": "ok" }
  ]
}
```

**Rules:**
- Health check NEVER returns 500 (it's the last-resort diagnostic)
- Health check NEVER exposes secret values
- Health check has a 5-second timeout per component
- If any component `fail`s, overall status is `unhealthy`
- If any component `warn`s, overall status is `degraded`
- Health check is NOT rate-limited
- Health check does NOT require authentication

### Backup

**Automated backup procedure:**
1. Lock the SQLite database (WAL checkpoint)
2. Copy `data/valoric.sqlite` to `data/backups/valoric-{timestamp}.sqlite`
3. Compute SHA-256 checksum of the backup
4. Store the backup record
5. Verify the backup by opening it and running a simple query
6. Delete backups older than 30 days
7. Return the backup record

**Manual backup:**
```
POST /api.php action=backup
```
Requires authentication. Returns the backup record.

**Restore:**
```
POST /api.php action=restore backup_id=bak-abc123def456
```
Requires authentication. Steps:
1. Verify the backup exists and checksum matches
2. Create a restore point (backup of current state)
3. Replace the live database with the backup
4. Verify the restored database
5. If verification fails, roll back to the restore point

### Logging

Every request produces structured logs:

```
[INFO] req-abc123def456 action=generate status=200 latency_ms=342 user_id=42
[ERROR] req-abc123def456 action=webhook error=invalid_signature remote_ip=172.16.0.1
[WARN] req-abc123def456 rate_limit=hit action=login email_attempts=4
```

**Log rules:**
- Logs NEVER contain: passwords, API keys, session tokens, Stripe secrets, raw user content
- Logs MAY contain: user_id, workspace_id, action, status codes, latency, error codes
- Log level defaults to `info` in production
- Debug logging can be enabled per-request via `?debug=1` (non-production only)
- Logs include the request_id for correlation

### Rate Limiting (Infrastructure Layer)

Rate limits are enforced in this order:
1. **Nginx/platform layer** — global IP-based rate limit (100 req/sec per IP)
2. **Application layer** — per-action limits as defined in the Workspace & Auth spec
3. **Domain layer** — per-workspace action limits (generations per day, etc.)

If rate limit storage (Redis/file) is unavailable, fail OPEN (allow requests) but log a warning. Rate limiting should never be a single point of failure.

### Rollback

**Application rollback:**
1. Deploy previous version code
2. Health check should pass
3. If health check fails, investigate before proceeding
4. Database schema is backward-compatible (additive changes only)

**Database rollback:**
1. Identify the issue
2. Stop writes
3. Restore from the latest verified backup
4. Replay any webhook events that arrived after the backup
5. Resume writes

**Rollback is NOT a feature — it's a procedure.** The system supports it through:
- Immutable publications (can't lose published content)
- Backups (point-in-time recovery)
- Additive schema changes (no destructive migrations)
- Versioned deployments (can redeploy previous version)

### Deployment Checklist

Before marking a deployment as "done":

- [ ] `APP_SECRET` is set and not the default value
- [ ] `APP_ENV=production`
- [ ] Health check returns `healthy`
- [ ] PHPUnit suite passes (40+ tests)
- [ ] Landing page loads
- [ ] Registration → login → logout works
- [ recipe catalog loads with 3+ recipes
- [ ] Generate → preview works
- ] Project save → reopen works
- ] Export downloads a valid HTML file
- ] Stripe test-mode checkout completes (test card: 4242 4242 4242 4242)
- ] Stripe webhook processes in test mode
- ] Backup runs successfully
- ] Restore from backup is verified
- ] Security headers present on all responses
- ] CSP doesn't block the app from functioning
- ] Rate limits are active (verified by testing)
- ] Logs are being written and don't contain secrets
- ] Health check endpoint returns all components passing

### Incident Response

**If the application is down:**
1. Health check confirms which component failed
2. If database: restore from backup
3. If disk space: clear old backups, scale storage
4. If code: rollback to previous version
5. If external service (Stripe): disable billing features, show maintenance page
6. Notify users via status page / email

**If data loss is detected:**
1. Stop all writes
2. Identify the last known good backup
3. Assess data loss window (backup time → incident time)
4. Restore from backup
5. Replay any webhook events that can be recovered
6. Notify affected users

## Scenarios

### Scenario: Health check returns healthy when all components pass
- **GIVEN** all components are functional
- **WHEN** the health check endpoint is called
- **THEN** the response has status `healthy`
- **AND** all component checks have status `pass`
- **AND** each check reports its latency in milliseconds

### Scenario: Health check reports degraded when disk space is low
- **GIVEN** the data directory has less than 100MB free
- **WHEN** the health check endpoint is called
- **THEN** the response has status `degraded`
- **AND** the `disk_space` check has status `warn`
- **AND** the app continues to function

### Scenario: Health check reports unhealthy when database is unreachable
- **GIVEN** the SQLite database file is corrupted or unreadable
- **WHEN** the health check endpoint is called
- **THEN** the response has status `unhealthy`
- **AND** the `database` check has status `fail`
- **AND** the response does NOT contain any database file paths or internal details

### Scenario: Health check never exposes secrets
- **GIVEN** a health check is performed
- **WHEN** the response is returned
- **THEN** it does not contain any secret values, database paths, or stack traces
- **AND** it is safe to expose to unauthenticated callers

### Scenario: Backup creates a verified copy of the database
- **GIVEN** a backup is triggered
- **WHEN** the backup completes
- **THEN** a copy of the database exists in the backups directory
- **AND** the backup has a SHA-256 checksum
- **AND** the backup can be opened and queried successfully
- **AND** the backup record has status `complete`

### Scenario: Restore from backup recovers the database
- **GIVEN** a backup exists
- **WHEN** restore is triggered with the backup id
- **THEN** the live database is replaced with the backup
- **AND** the application functions normally after restore
- **AND** a restore point (pre-restore backup) is preserved

### Scenario: Backup older than 30 days is automatically deleted
- **GIVEN** a backup that was created 31 days ago
- **WHEN** a new backup is triggered
- **THEN** the old backup is deleted
- **AND** only the most recent 30 days of backups are retained

### Scenario: Logs never contain secret values
- **GIVEN** a request includes an API key in the body
- **WHEN** the request is logged
- **THEN** the log entry does not contain the API key
- **AND** the log entry contains the action and request_id

### Scenario: Application fails to start when required secret is missing
- **GIVEN** `APP_SECRET` is not set in production
- **WHEN** the application attempts to handle a request
- **THEN** it returns HTTP 500
- **AND** the response body is `{ "error": "INTERNAL_ERROR" }` (generic)
- **AND** the log contains the specific missing secret name

### Scenario: Rollback to previous version restores functionality
- **GIVEN** a deployment causes a health check failure
- **WHEN** the previous version is deployed
- **THEN** the health check returns `healthy`
- **AND** no data is lost during rollback
- **AND** all existing sessions remain valid

### Scenario: Rate limit storage failure fails open
- **GIVEN** the rate limit storage is unavailable
- **WHEN** a request is made
- **THEN** the request is allowed (not blocked)
- **AND** a warning is logged about rate limit storage failure
- **AND** the application does not return a 500 error

### Scenario: Security headers are present on all responses
- **GIVEN** any request to the application
- **WHEN** the response is returned
- **THEN** it includes `X-Content-Type-Options: nosniff`
- **AND** it includes `X-Frame-Options: DENY`
- **AND** it includes `Content-Security-Policy` appropriate to the response type
- **AND** it includes `Referrer-Policy: strict-origin-when-cross-origin`

### Scenario: Full smoke test passes before marking deployment complete
- **GIVEN** a fresh deployment
- **WHEN** the deployment checklist is executed
- **THEN** all 20+ checklist items pass
- **AND** the application is marked as ready for traffic
