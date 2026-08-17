# Spec: Workspace & Auth — Session Hardening, CSRF, Ownership, Rate Limits

## Type Contracts

### UserId
```typescript
type UserId = int & Positive
```

### WorkspaceId
```typescript
type WorkspaceId = int & Positive
```

### SessionId
```typescript
type SessionId = string & { pattern: "^sess-[a-zA-Z0-9]{32}$" }
```
A server-generated identifier. Format: `sess-` followed by 32 alphanumeric characters (192 bits of entropy minimum).

### CsrfToken
```typescript
type CsrfToken = string & { pattern: "^csrf-[a-zA-Z0-9]{32}$" }
```
Bound to the session. Rotated on login and on privilege escalation.

### Email
```typescript
type Email = string & {
  pattern: "^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$"
  maxLen: 254
}
```

### Password
```typescript
type Password = string & { minLen: 8, maxLen: 128 }
```
No complexity rules at the type level. Length only. (NIST 800-63B aligned.)

### PasswordHash
```typescript
type PasswordHash = string & { pattern: "^\$2y\$[0-9]{2}\$.{53}$" }
```
bcrypt output only. Cost factor defaults to 12.

### Session
```typescript
type Session = {
  id: SessionId
  user_id: UserId
  workspace_id: WorkspaceId
  csrf_token: CsrfToken
  created_at: ISO8601Timestamp
  last_activity_at: ISO8601Timestamp
  expires_at: ISO8601Timestamp
  ip_hash: string & { pattern: "^[a-f0-9]{64}$" }  // SHA-256 of IP, not the raw IP
  user_agent_hash: string & { pattern: "^[a-f0-9]{64}$" }  // SHA-256 of UA
}
```
Sessions have a hard expiry (`expires_at`) and an idle timeout (derived from `last_activity_at`).
- Hard expiry: 30 days from creation
- Idle timeout: 2 hours from last activity
- Whichever comes first wins

### RateLimitKey
```typescript
type RateLimitKey =
  | { type: "ip"; ip_hash: string }
  | { type: "user"; user_id: UserId }
  | { type: "session"; session_id: SessionId }
  | { type: "email"; email: string }
```

### RateLimitBucket
```typescript
type RateLimitBucket = {
  key: RateLimitKey
  window_start: ISO8601Timestamp
  window_seconds: int & Positive
  max_requests: int & Positive
  current_count: int & NonNegative
}
```

## Rate Limit Rules

| Endpoint | Key | Window | Max | Notes |
|---|---|---|---|---|
| `POST /api.php` action=register | ip | 1 hour | 5 | Per IP address |
| `POST /api.php` action=register | email | 1 hour | 1 | Per email |
| `POST /api.php` action=login | ip | 15 min | 10 | Per IP address |
| `POST /api.php` action=login | email | 15 min | 3 | Per email |
| `POST /api.php` action=generate | session | 1 min | 5 | Per session |
| `POST /api.php` action=refine | session | 1 min | 3 | Per session |
| `POST /api.php` action=project-create | session | 1 min | 10 | Per session |
| `POST /api.php` action=subscribe | session | 1 hour | 3 | Per session |
| All authenticated actions | session | 1 min | 60 | Global per-session cap |

When a rate limit is exceeded:
- HTTP 429
- Response includes `Retry-After` header (seconds until window resets)
- Response body: `{ "error": "RATE_LIMITED", "retry_after": <seconds> }`
- No server-side work is performed

## CSRF Contract

### Token lifecycle:
1. Generated on login and stored in the session
2. Sent to the client in the login/register response as `csrf_token` in the JSON body
3. Client stores it in memory (NOT localStorage — XSS readable)
4. Client sends it in every state-changing request header: `X-Csrf-Token: <token>`
5. Server validates it matches the session's `csrf_token`
6. Reused tokens are rejected (one-time per request — regenerated after each successful state change)

### Requests that require CSRF:
- All POST requests EXCEPT `login` and `register` (those establish the session, so no token exists yet)

### CSRF failure:
- HTTP 403
- Response body: `{ "error": "AUTH_CSRF_INVALID" }`
- The action is NOT performed
- The session is NOT destroyed (that would be a self-DoS)

## Session Contract

### Registration:
```
Input: { email: Email, password: Password }
Output: { user_id, email, workspace_id, csrf_token, session_id }
```
- Email is normalized: lowercased, trimmed
- Email uniqueness is enforced at the database level
- On duplicate: return `{ error: "AUTH_EMAIL_EXISTS" }` (NOT "already registered" — same message whether or not the email exists)
- Password is hashed with bcrypt (cost 12)
- A workspace is automatically created for the new user
- A session is created and the session ID is set as an HTTP-only cookie
- Response includes `csrf_token` in the body (client must store it in memory)

### Login:
```
Input: { email: Email, password: Password }
Output: { user_id, email, workspace_id, csrf_token, session_id }
```
- Email is normalized (lowercased, trimmed)
- On invalid credentials: return `{ error: "AUTH_CREDENTIALS_INVALID" }` (same message for wrong email AND wrong password — prevents enumeration)
- On success: regenerate session ID, create new session, set new cookie, return new csrf_token
- On success: reset rate limit counters for the email

### Logout:
```
Input: {}
Output: { ok: true }
```
- Session is destroyed server-side
- Cookie is cleared (Set-Cookie with expires in the past)
- Session record is deleted from storage

### Session Validation (every authenticated request):
1. Read session ID from cookie (not from body or query string)
2. Look up session in storage
3. Check `expires_at` is in the future
4. Check `last_activity_at` is within idle timeout
5. If valid: update `last_activity_at` to now
6. If invalid: return `{ error: "AUTH_SESSION_EXPIRED" }` with HTTP 401

## Ownership Contract

Every project operation enforces ownership:

```
Given: request with session → session.workspace_id
Given: target resource with resource.workspace_id
Assert: session.workspace_id == resource.workspace_id
```

If the assertion fails:
- HTTP 404 (not 403 — 403 reveals the resource exists)
- Response body: `{ error: "NOT_FOUND" }`
- The error is identical to "resource doesn't exist"

This applies to:
- project-get, project-update, project-delete
- publish, unpublish, export
- any future resource types

## Scenarios

### Scenario: Registration with valid input succeeds
- **GIVEN** a unique email and password of 8+ characters
- **WHEN** registration is attempted
- **THEN** a user record is created
- **AND** a workspace is created owned by the user
- **AND** a session is created
- **AND** the response includes `csrf_token` and `session_id`
- **AND** an HTTP-only cookie is set

### Scenario: Registration with duplicate email fails without revealing existence
- **GIVEN** an email that already exists
- **WHEN** registration is attempted
- **THEN** the response is `{ error: "AUTH_EMAIL_EXISTS" }`
- **AND** the HTTP status is 409
- **AND** no new user or session is created

### Scenario: Registration with short password fails
- **GIVEN** a password of 7 characters
- **WHEN** registration is attempted
- **THEN** the response is `{ error: "AUTH_PASSWORD_TOO_SHORT", field: "password" }`
- **AND** the HTTP status is 422

### Scenario: Login with correct credentials succeeds
- **GIVEN** a registered user
- **WHEN** login is attempted with correct email and password
- **THEN** a new session is created
- **AND** the response includes a fresh `csrf_token`
- **AND** the cookie is set

### Scenario: Login with wrong password fails identically to wrong email
- **GIVEN** a registered user
- **WHEN** login is attempted with wrong password
- **THEN** the response is `{ error: "AUTH_CREDENTIALS_INVALID" }`
- **AND** the HTTP status is 401
- **AND** the response body is byte-identical to the "wrong email" case

### Scenario: Request without CSRF token is rejected
- **GIVEN** an authenticated session
- **WHEN** a state-changing POST request is made without `X-Csrf-Token` header
- **THEN** the response is `{ error: "AUTH_CSRF_INVALID" }` with HTTP 403
- **AND** the action is not performed

### Scenario: Request with wrong CSRF token is rejected
- **GIVEN** an authenticated session with token `csrf-abc...`
- **WHEN** a state-changing POST request is made with `X-Csrf-Token: csrf-wrong...`
- **THEN** the response is `{ error: "AUTH_CSRF_INVALID" }` with HTTP 403

### Scenario: Expired session is rejected
- **GIVEN** a session that has exceeded its idle timeout
- **WHEN** an authenticated request is made
- **THEN** the response is `{ error: "AUTH_SESSION_EXPIRED" }` with HTTP 401
- **AND** the client should redirect to login

### Scenario: Cross-workspace access returns not-found
- **GIVEN** workspace A owns project X
- **WHEN** workspace B requests project X
- **THEN** the response is `{ error: "NOT_FOUND" }` with HTTP 404
- **AND** the response does not differ from "project doesn't exist"

### Scenario: Rate limit blocks excessive registration attempts
- **GIVEN** an IP address that has made 5 registration attempts in the last hour
- **WHEN** a 6th registration attempt is made from the same IP
- **THEN** the response has HTTP 429
- **AND** the response includes `Retry-After` header
- **AND** the response body is `{ "error": "RATE_LIMITED", "retry_after": <seconds> }`

### Scenario: Rate limit blocks excessive login attempts per email
- **GIVEN** an email that has had 3 failed login attempts in 15 minutes
- **WHEN** a 4th login attempt is made for that email
- **THEN** the response has HTTP 429
- **AND** the account is NOT locked (rate limit is temporary, not permanent lockout)

### Scenario: Session activity timestamp updates on each request
- **GIVEN** a valid session
- **WHEN** an authenticated request is made
- **THEN** the session's `last_activity_at` is updated to the request time
- **AND** the idle timeout is extended

### Scenario: Logout destroys the session
- **GIVEN** a valid session
- **WHEN** logout is called
- **THEN** the session record is deleted
- **AND** the response includes `Set-Cookie` to clear the session cookie
- **AND** subsequent requests with the old session ID return 401

### Scenario: CSRF token rotates after successful state change
- **GIVEN** an authenticated session with token `csrf-old...`
- **WHEN** a project is saved
- **THEN** the response includes a NEW `csrf_token` in the body
- **AND** the old token is no longer valid
- **AND** the next request must use the new token
