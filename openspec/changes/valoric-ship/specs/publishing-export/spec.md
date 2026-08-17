# Spec: Publishing & Export — Immutable Snapshots, Public Routes, Security Headers

## Type Contracts

### PublicationId
```typescript
type PublicationId = string & { pattern: "^pub-[a-z0-9]{12}$" }
```
System-generated, unique per publication.

### PublicationStatus
```typescript
type PublicationStatus =
  | "draft"        // created but not yet made public
  | "published"    // publicly accessible
  | "unpublished"  // was published, now withdrawn
  | "archived"     // superseded by a newer publication
```
State machine: `draft → published → unpublished → archived`. No backward transitions except `unpublished → published` (re-publish).

### Publication
```typescript
type Publication = {
  id: PublicationId
  project_id: int & Positive
  workspace_id: WorkspaceId
  status: PublicationStatus
  document_version: int & Positive    // which version of the document was rendered
  html: string                        // the immutable rendered HTML snapshot
  public_slug: string & { pattern: "^[a-z0-9-]{8,60}$" }  // URL-safe identifier
  published_at: ISO8601Timestamp | null
  unpublished_at: ISO8601Timestamp | null
  created_at: ISO8601Timestamp
  updated_at: ISO8601Timestamp
}
```
Publications are **immutable snapshots**. Once created, the HTML cannot be changed. To "update" a publication, create a new one from the current document and archive the old one.

### PublicSlug
```typescript
type PublicSlug = string & {
  pattern: "^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$"
  minLen: 8
  maxLen: 60
}
```
URL-safe slug. Lowercase alphanumeric with hyphens. No leading/trailing hyphens. No consecutive hyphens. Must be unique across all publications.

### ExportFormat
```typescript
type ExportFormat = "html" | "zip"
```
- `html`: raw HTML file
- `zip`: HTML + minimal README

### ExportResult
```typescript
type ExportResult =
  | { ok: true; filename: string; content: string; mime: string }
  | { ok: false; error: ExportErrorCode }
```

### ExportErrorCode
```typescript
type ExportErrorCode =
  | "EXPORT_NOT_ENTITLED"
  | "EXPORT_LIMIT_REACHED"
  | "EXPORT_RENDER_FAILED"
  | "EXPORT_OWNERSHIP_FAILED"
```

## Security Headers

Every response from the PHP application MUST include:

```
Strict-Transport-Security: max-age=63072000; includeSubDomains; preload
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'
```

For **published site pages** (public route), CSP is more permissive:
```
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' https:; frame-ancestors 'none'
```
But NEVER includes `unsafe-eval` or `data:` in script-src.

For **API responses** (JSON):
```
Content-Type: application/json; charset=utf-8
X-Content-Type-Options: nosniff
Content-Security-Policy: default-src 'none'; frame-ancestors 'none'
```

## Behavioral Contracts

### Export

1. **Verify ownership** — session workspace_id MUST match project workspace_id
2. **Check entitlement** — workspace must have export capability
3. **Check limit** — workspace must not have exceeded exports_limit (if not -1)
4. **Render** — the current document is rendered to HTML
5. **Increment counter** — exports_used += 1
6. **Return** — the HTML as a downloadable file with headers:
   - `Content-Type: text/html; charset=utf-8`
   - `Content-Disposition: attachment; filename="<slug>.html"`
   - `X-Content-Type-Options: nosniff`
   - All standard security headers

The export is a **point-in-time snapshot**. Subsequent edits to the document do not affect already-exported files.

### Publish

1. **Verify ownership** — session workspace_id MUST match project workspace_id
2. **Check entitlement** — workspace must have `publishing_enabled`
3. **Validate document** — the document MUST pass full validation
4. **Generate slug** — if no slug provided, auto-generate from project name (normalized)
5. **Check slug uniqueness** — if slug exists, append short random suffix
6. **Render snapshot** — render the document to HTML NOW (immutable)
7. **Create publication record** — with status `draft`
8. **Transition to `published`** — set published_at, status = `published`
9. **Return** — the publication with `public_url` field

### Unpublish

1. Verify ownership
2. Check publication status is `published`
3. Set status to `unpublished`, set unpublished_at
4. The public route stops serving the content immediately
5. The project is NOT affected
6. The publication record is preserved (for audit)

### Republish

1. Verify ownership
2. Check publication status is `unpublished`
3. Set status back to `published`, clear unpublished_at
4. The public route serves the content again

### Replace (create new version)

1. Verify ownership
2. The existing `published` publication is set to `archived`
3. A new publication is created from the current document
4. The new publication has the same slug (if desired) or a new one
5. The public route now serves the new version

### Public Route

The public route serves published HTML:
```
GET /p/{slug}
```

1. Look up publication by slug
2. If not found OR status != `published` → HTTP 404
3. Serve the HTML snapshot with:
   - Standard published-site security headers
   - `Cache-Control: public, max-age=300` (5-minute cache)
   - NO workspace, user, or editor data in the response
4. The response MUST NOT contain:
   - Any reference to the editor/studio
   - Any session cookies
   - Any workspace/user identifiers
   - Any CSRF tokens
   - Any API endpoints

### Filename Generation

Export filenames are derived from the project name:
```
slug = project_name.toLowerCase()
  .replace(/[^a-z0-9]+/g, '-')
  .replace(/^-+|-+$/g, '')
  .substring(0, 50)
filename = slug + '.html'
```

If the project name produces an empty slug, use `site-{date}.html`.

## Scenarios

### Scenario: Export produces a valid downloadable HTML file
- **GIVEN** an authenticated user with an owned project
- **WHEN** export is requested
- **THEN** the response has Content-Type `text/html`
- **AND** the response has Content-Disposition with a `.html` filename
- **AND** the HTML is a complete, standalone document
- **AND** the HTML renders correctly in a browser

### Scenario: Export increments the usage counter
- **GIVEN** a workspace with `exports_used: 0`
- **WHEN** an export is performed
- **THEN** `exports_used` is now 1
- **AND** the entitlement service tracks this

### Scenario: Export is blocked when limit reached
- **GIVEN** a workspace on a plan with `exports_limit: 5` and `exports_used: 5`
- **WHEN** export is attempted
- **THEN** the response is `{ error: "EXPORT_LIMIT_REACHED" }`
- **AND** the counter is NOT incremented

### Scenario: Publish creates an immutable snapshot
- **GIVEN** an authenticated user with a valid project
- **WHEN** publish is requested
- **THEN** a publication record is created with the rendered HTML
- **AND** subsequent edits to the project do NOT change the publication's HTML
- **AND** the public route serves the snapshot

### Scenario: Publish generates a URL-safe slug
- **GIVEN** a project named "My Awesome Bakery!"
- **WHEN** publish is requested
- **THEN** the publication slug is `my-awesome-bakery` (or similar)
- **AND** the slug is lowercase, hyphenated, no special characters
- **AND** the slug is at least 8 characters

### Scenario: Unpublish makes the public route return 404
- **GIVEN** a published project at `/p/my-bakery`
- **WHEN** unpublish is called
- **THEN** `GET /p/my-bakery` returns HTTP 404
- **AND** the project is still accessible in the editor

### Scenario: Republish makes the public route serve again
- **GIVEN** an unpublished publication
- **WHEN** republish is called
- **THEN** `GET /p/{slug}` serves the content again
- **AND** the publication status is `published`

### Scenario: Replacing a publication archives the old version
- **GIVEN** a published publication `pub-old11111`
- **WHEN** a new publication is created for the same project with the same slug
- **THEN** `pub-old11111` has status `archived`
- **AND** the new publication has status `published`
- **AND** the public route serves the new version

### Scenario: Public route does not leak workspace data
- **GIVEN** a published project
- **WHEN** `GET /p/{slug}` is fetched
- **THEN** the response contains NO references to:
  - The workspace ID
  - The user's email
  - The editor/studio
  - Session cookies
  - CSRF tokens
- **AND** the response headers include `X-Frame-Options: DENY`
- **AND** the response headers include a restrictive CSP

### Scenario: Public route returns 404 for unpublished content
- **GIVEN** a publication with status `unpublished`
- **WHEN** `GET /p/{slug}` is fetched
- **THEN** the response is HTTP 404
- **AND** the response does not differ from "slug doesn't exist"

### Scenario: Export filename handles edge cases
- **GIVEN** a project named "!@#$%"
- **WHEN** export is requested
- **THEN** the filename is `site-2026-08-17.html` (fallback)
- **AND** the export succeeds

### Scenario: Cross-workspace export is blocked
- **GIVEN** workspace A owns project X
- **WHEN** workspace B attempts to export project X
- **THEN** the response is `{ error: "EXPORT_OWNERSHIP_FAILED" }` with HTTP 404
- **AND** the response is identical to "project doesn't exist"

### Scenario: All API responses include security headers
- **WHEN** any API response is returned
- **THEN** it includes `X-Content-Type-Options: nosniff`
- **AND** it includes `Content-Security-Policy: default-src 'none'`
- **AND** it includes `X-Frame-Options: DENY`

### Scenario: Export HTML is a complete standalone document
- **WHEN** an export is performed
- **THEN** the HTML starts with `<!DOCTYPE html>`
- **AND** the HTML ends with `</html>`
- **AND** the HTML is self-contained (no external dependencies except CDN links)
- **AND** all user content is HTML-escaped
