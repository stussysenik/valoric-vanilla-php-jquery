# Phase 4: Publish & Export

> Status: **Draft** · Phase: Implementation Ready · Priority: P0

---

## 1. Overview

Users can create projects inside workspaces, but those projects are invisible to the world. Phase 4 makes them **tangible**: a user can export a project as a self-contained, downloadable artifact, or publish it to a live URL hosted by the platform.

**Core principle:** Publishing is a workspace-scoped action. A user can only publish projects in workspaces they belong to. A hosted site is addressable only through its workspace-assigned subdomain or a verified custom domain.

---

## 2. Architecture

```
┌──────────────────────────────────────────────────────┐
│                    Request Layer                       │
│                                                       │
│   /api/workspaces/:wsId/projects/:projId/export       │
│   /api/workspaces/:wsId/projects/:projId/publish      │
│   /api/workspaces/:wsId/projects/:projId/versions     │
│                                                       │
├──────────────────────────────────────────────────────┤
│                  Authorization Layer                   │
│                                                       │
│   CSRF check → Session valid? → Workspace member?     │
│   Project belongs to workspace?                        │
│                                                       │
├──────────────────────────────────────────────────────┤
│                  Pipeline Layer                        │
│                                                       │
│   Export Pipeline:                                    │
│     Build → Snapshot → Archive → Stream to client     │
│                                                       │
│   Publish Pipeline:                                   │
│     Build → Snapshot → Deploy → DNS register → Ready  │
│                                                       │
├──────────────────────────────────────────────────────┤
│                   Storage Layer                        │
│                                                       │
│   Object Store:  builds/{buildId}/                    │
│                  sites/{siteId}/                      │
│   DB:            builds, sites, site_versions         │
│   DNS:           <ws>.platform.com → siteId           │
│                  custom.domain → siteId (verified)    │
└──────────────────────────────────────────────────────┘
```

### 2.1 Export vs. Publish

| Aspect | Export | Publish |
|--------|--------|---------|
| Output | `.zip` file download | Live URL |
| Triggered by | API call | API call |
| Result stored? | No (ephemeral) | Yes (persistent site) |
| Requires build? | Yes | Yes |
| CSRF required? | Yes | Yes |
| Rate limited? | Yes (see §7) | Yes (see §7) |
| Rollback possible? | N/A | Yes (version history) |

---

## 3. Data Model

### 3.1 New Tables

#### `builds`

Every export or publish action creates exactly one build record.

```sql
CREATE TABLE builds (
    id              TEXT PRIMARY KEY,           -- build-[hex]{32}
    workspace_id    TEXT NOT NULL REFERENCES workspaces(id),
    project_id      TEXT NOT NULL REFERENCES projects(id),
    triggered_by    TEXT NOT NULL REFERENCES users(id),
    type            TEXT NOT NULL CHECK (type IN ('export', 'publish')),
    status          TEXT NOT NULL DEFAULT 'pending'
                                    CHECK (status IN ('pending', 'building', 'completed', 'failed')),
    storage_key     TEXT,                       -- object store key for build artifacts
    error_message   TEXT,                       -- populated on failure
    created_at      INTEGER NOT NULL DEFAULT (strftime('%s','now')),
    completed_at    INTEGER
);

CREATE INDEX idx_builds_project ON builds(project_id);
CREATE INDEX idx_builds_workspace ON builds(workspace_id);
CREATE INDEX idx_builds_status ON builds(status);
```

#### `sites`

A published site. One active site per project at a time.

```sql
CREATE TABLE sites (
    id              TEXT PRIMARY KEY,           -- site-[hex]{32}
    workspace_id    TEXT NOT NULL REFERENCES workspaces(id),
    project_id      TEXT NOT NULL REFERENCES projects(id),
    subdomain       TEXT NOT NULL UNIQUE,       -- e.g. "my-workspace"
    custom_domain   TEXT UNIQUE,                -- NULL if using subdomain only
    custom_domain_verified INTEGER NOT NULL DEFAULT 0,  -- 0=pending, 1=verified, 2=failed
    current_version INTEGER NOT NULL DEFAULT 0, -- monotonically increasing
    published_by    TEXT NOT NULL REFERENCES users(id),
    status          TEXT NOT NULL DEFAULT 'active'
                                    CHECK (status IN ('active', 'suspended', 'deleted')),
    created_at      INTEGER NOT NULL DEFAULT (strftime('%s','now')),
    updated_at      INTEGER NOT NULL DEFAULT (strftime('%s','now'))
);

CREATE INDEX idx_sites_workspace ON sites(workspace_id);
CREATE INDEX idx_sites_project ON sites(project_id);
CREATE INDEX idx_sites_subdomain ON sites(subdomain);
CREATE INDEX idx_sites_custom_domain ON sites(custom_domain) WHERE custom_domain IS NOT NULL;
```

#### `site_versions`

Immutable snapshots. Every publish increments the version.

```sql
CREATE TABLE site_versions (
    id              TEXT PRIMARY KEY,           -- sv-[hex]{32}
    site_id         TEXT NOT NULL REFERENCES sites(id),
    version         INTEGER NOT NULL,           -- 1, 2, 3... per site
    build_id        TEXT NOT NULL REFERENCES builds(id),
    storage_key     TEXT NOT NULL,              -- object store key for this version's files
    manifest        TEXT NOT NULL,              -- JSON: { "files": [...], "entry": "index.html" }
    published_by    TEXT NOT NULL REFERENCES users(id),
    created_at      INTEGER NOT NULL DEFAULT (strftime('%s','now')),
    UNIQUE(site_id, version)
);

CREATE INDEX idx_site_versions_site ON site_versions(site_id);
```

### 3.2 Subdomain Allocation

The subdomain is derived from the workspace slug at site creation time. If the workspace slug is already taken (another workspace with the same slug published first), append a short random suffix: `my-workspace-a3f`.

Subdomains must match `^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$` — RFC 1123 label rules.

---

## 4. API Specification

### 4.1 Export a Project

```
POST /api/workspaces/:wsId/projects/:projId/export
```

**Headers:** `X-Csrf-Token: <token>`

**Response (200):** `application/octet-stream` — the `.zip` file.

**Response (202):** If the build is async (large project):
```json
{
  "buildId": "build-a1b2c3...",
  "status": "pending",
  "pollUrl": "/api/workspaces/ws-1/projects/proj-1/builds/build-a1b2c3..."
}
```

**Errors:**
- `404` — project not found or not in workspace
- `413` — project exceeds export size limit (see §7)
- `429` — rate limited
- `500` — build failed

### 4.2 Publish a Project

```
POST /api/workspaces/:wsId/projects/:projId/publish
```

**Headers:** `X-Csrf-Token: <token>`

**Request body:**
```json
{
  "subdomain": "my-workspace"     // optional, defaults to workspace slug
}
```

**Response (201):**
```json
{
  "siteId": "site-a1b2c3...",
  "url": "https://my-workspace.platform.com",
  "version": 1,
  "status": "active"
}
```

**Errors:**
- `400` — subdomain invalid or already taken
- `404` — project not found or not in workspace
- `409` — project already has an active site with this subdomain
- `429` — rate limited
- `500` — build/deploy failed

### 4.3 List Project Builds

```
GET /api/workspaces/:wsId/projects/:projId/builds
```

**Response (200):**
```json
{
  "builds": [
    {
      "buildId": "build-a1b2c3...",
      "type": "publish",
      "status": "completed",
      "createdAt": 1716000000,
      "completedAt": 1716000012
    }
  ]
}
```

### 4.4 Get Build Status / Download

```
GET /api/workspaces/:wsId/projects/:projId/builds/:buildId
```

**Response (200) — completed export:**
- If the build type is `export` and status is `completed`, streams the `.zip` file with `Content-Disposition: attachment; filename="<project-name>-<buildId>.zip"`.
- Otherwise returns JSON status:
```json
{
  "buildId": "build-a1b2c3...",
  "status": "building",
  "progress": 45
}
```

### 4.5 List Site Versions

```
GET /api/workspaces/:wsId/sites/:siteId/versions
```

**Response (200):**
```json
{
  "versions": [
    {
      "version": 3,
      "siteVersionId": "sv-d4e5f6...",
      "publishedBy": "user-...",
      "createdAt": 1716000000
    },
    { "version": 2, ... },
    { "version": 1, ... }
  ]
}
```

### 4.6 Rollback to a Version

```
POST /api/workspaces/:wsId/sites/:siteId/rollback
```

**Headers:** `X-Csrf-Token: <token>`

**Request body:**
```json
{
  "version": 2
}
```

Creates a **new** version (N+1) whose contents are a copy of the target version. The site's `current_version` advances. Nothing is ever deleted — only superseded.

**Response (200):**
```json
{
  "siteId": "site-a1b2c3...",
  "version": 4,
  "status": "active",
  "rolledBackFrom": 2
}
```

### 4.7 Custom Domain

#### Add custom domain
```
POST /api/workspaces/:wsId/sites/:siteId/domains
```

**Request body:**
```json
{
  "domain": "www.example.com"
}
```

**Response (202):**
```json
{
  "domain": "www.example.com",
  "verified": false,
  "verification": {
    "type": "dns_txt",
    "name": "_platform.example.com",
    "value": "verify=site-a1b2c3..."
  }
}
```

#### Check verification status
```
GET /api/workspaces/:wsId/sites/:siteId/domains/:domain
```

**Response (200):**
```json
{
  "domain": "www.example.com",
  "verified": true,
  "sslStatus": "provisioned",        // provisioning | provisioned | failed
  "sslProvisionedAt": 1716000000
}
```

#### Remove custom domain
```
DELETE /api/workspaces/:wsId/sites/:siteId/domains/:domain
```

**Response (204)**

### 4.8 Unpublish a Site

```
DELETE /api/workspaces/:wsId/sites/:siteId
```

**Headers:** `X-Csrf-Token: <token>`

Soft-delete: sets `status = 'deleted'`. The subdomain is released for reclamation after 30 days. All `site_versions` are retained for 30 days, then purged by a background job.

**Response (204)**

---

## 5. Build Pipeline

### 5.1 Pipeline Steps

```
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│ Validate │───▶│  Build   │───▶│ Snapshot │───▶│ Deploy   │
│          │    │          │    │          │    │          │
│ - AuthZ  │    │ - Compile│    │ - Write  │    │ - Store  │
│ - Limits │    │ - Assets │    │   to obj │    │ - DNS    │
│ - Quotas │    │ - Bundle │    │   store  │    │ - SSL    │
└──────────┘    └──────────┘    └──────────┘    └──────────┘
      │                │               │               │
      ▼                ▼               ▼               ▼
   fail fast        status:        status:         status:
   (4xx)         building       completed       active
```

### 5.2 Build Output Structure

Object store key: `builds/{buildId}/`

```
builds/{buildId}/
├── index.html
├── assets/
│   ├── main.[hash].js
│   ├── style.[hash].css
│   └── ...
└── manifest.json
```

`manifest.json`:
```json
{
  "entry": "index.html",
  "files": [
    { "path": "index.html", "size": 4521, "hash": "sha256-abc..." },
    { "path": "assets/main.[hash].js", "size": 89234, "hash": "sha256-def..." }
  ],
  "generatedAt": 1716000000
}
```

### 5.3 Build Timeout

- **Small projects** (< 10 MB): synchronous, response returns the file directly.
- **Large projects** (> 10 MB): async. Client polls `GET /builds/:buildId`.
- **Hard timeout:** 60 seconds. Build status set to `failed` if exceeded.

---

## 6. Hosted Sites Routing

### 6.1 Subdomain Resolution

Incoming request to `https://<subdomain>.platform.com`:

1. Extract subdomain from `Host` header.
2. Lookup `sites` table by `subdomain`.
3. If not found → 404.
4. If `status != 'active'` → 503 with `Retry-After: 3600`.
5. If `custom_domain_verified = 0` and request `Host` matches `custom_domain` → 200 with a "pending verification" interstitial page.
6. Serve files from object store at `sites/{siteId}/v{current_version}/`.

### 6.2 Custom Domain Resolution

Incoming request to `https://www.example.com`:

1. Lookup `sites` table by `custom_domain`.
2. If not found → 404.
3. If `custom_domain_verified = 0` → interstitial page.
4. If `custom_domain_verified = 2` → 503.
5. Serve from object store as above.

### 6.3 SPA Fallback

All unmatched paths within a site should fall back to `index.html` (for client-side routing). Static assets (files with extensions: `.js`, `.css`, `.png`, `.svg`, `.woff2`, etc.) that don't exist should 404 — not fall back.

---

## 7. Rate Limiting & Quotas

### 7.1 Rate Limits

| Endpoint | Scope | Limit | Window |
|----------|-------|-------|--------|
| Export | Per workspace | 10 | 1 hour |
| Export | Per user | 20 | 1 hour |
| Publish | Per workspace | 5 | 1 hour |
| Publish | Per user | 10 | 1 hour |
| Rollback | Per site | 3 | 1 hour |
| Domain verify check | Per site | 30 | 15 min |

All rate-limited endpoints return `429` with `Retry-After` header (seconds until reset).

### 7.2 Quotas

| Resource | Free tier | Notes |
|----------|-----------|-------|
| Exports / month | 50 | Per workspace |
| Published sites | 3 | Per workspace |
| Custom domains / site | 1 | |
| Max build size | 50 MB | Unzipped |
| Storage per site | 250 MB | All versions combined |
| Bandwidth / month | 1 GB | Per site |

Quotas return `413` (payload too large) or `402` (payment required) when exceeded.

---

## 8. Security

### 8.1 Access Control

- All publish/export endpoints require a valid session + CSRF token.
- All workspace-scoped endpoints validate the project belongs to the workspace.
- Cross-workspace access returns **404** (never 403) — same convention as existing routes.
- Site versions are immutable. No endpoint can modify a published version in place.
- Rollback creates a new version — it never overwrites.

### 8.2 Content Security

- Hosted sites are served from a **separate origin** (`*.platform.com`) — isolated from the main app origin.
- The main app's CSP does **not** apply to hosted sites. Each hosted site gets a default CSP:
  ```
  default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'
  ```
- User-uploaded assets served from hosted sites must be served with `Content-Disposition: attachment` for non-web-safe MIME types (`.exe`, `.dll`, `.bat`, etc.).
- Hosted sites cannot set their own headers (no `iframe` bypass, no HSTS bypass from inside the site).

### 8.3 Subdomain Takeover Prevention

- A subdomain can only be claimed if the workspace slug is unique among active sites.
- When a site is unpublished, the subdomain is held in a **30-day quarantine** before release.
- Background job checks for dangling DNS records pointing to deleted sites and removes them.

### 8.4 Custom Domain Verification

- TXT record at `_platform.<domain>` must contain `verify=<siteId>`.
- Verification is checked on a background cron (every 5 minutes) and on-demand via the API.
- SSL is provisioned automatically after verification via ACME (Let's Encrypt). Status tracked in `custom_domain_verified` and `sslStatus`.
- A domain can only be attached to **one** site at a time. Attempting to add a domain already verified by another site returns `409`.

---

## 9. Storage Architecture

### 9.1 Object Store Layout

```
builds/
└── {buildId}/
    ├── index.html
    ├── assets/
    └── manifest.json

sites/
└── {siteId}/
    ├── v1/                          # version 1 files
    │   ├── index.html
    │   └── assets/
    ├── v2/                          # version 2 files
    └── current -> v2/               # symlink to active version
```

### 9.2 Cleanup Rules

| Data | Retention After Deletion |
|------|--------------------------|
| Export build artifacts | 24 hours (ephemeral) |
| Site versions (unpublished site) | 30 days, then purged |
| Domain verification records | 30 days after removal |
| Failed builds | 7 days |
| Build logs | 30 days |

---

## 10. Error Handling

### 10.1 Error Response Format

All error responses follow the existing convention:

```json
{
  "error": "subdomain_taken",
  "message": "The subdomain 'my-workspace' is already in use."
}
```

### 10.2 Error Codes

| Code | HTTP | When |
|------|------|------|
| `project_not_found` | 404 | Project doesn't exist or not in workspace |
| `site_not_found` | 404 | Site doesn't exist or not in workspace |
| `subdomain_invalid` | 400 | Subdomain doesn't match RFC 1123 |
| `subdomain_taken` | 400 | Subdomain already claimed by active site |
| `build_size_exceeded` | 413 | Project exceeds 50 MB unzipped |
| `quota_exceeded` | 402 | Workspace quota exhausted |
| `domain_already_verified` | 409 | Custom domain verified by another site |
| `domain_verification_failed` | 400 | TXT record not found or incorrect |
| `build_failed` | 500 | Build pipeline error (see `error_message` in build record) |
| `rate_limited` | 429 | Rate limit exceeded (see `Retry-After` header) |

---

## 11. Background Jobs

| Job | Frequency | Purpose |
|-----|-----------|---------|
| `cleanup_expired_builds` | Hourly | Delete export artifacts older than 24h |
| `cleanup_deleted_sites` | Daily | Purge site data older than 30 days |
| `verify_custom_domains` | Every 5 min | Check TXT records, provision SSL |
| `quota_enforcement` | Daily | Flag workspaces exceeding free tier |
| `subdomain_reclamation` | Daily | Release quarantined subdomains after 30 days |
| `ssl_renewal` | Every 7 days | Renew Let's Encrypt certs expiring within 14 days |

---

## 12. Implementation Order

| Step | Component | Depends On |
|------|-----------|------------|
| 1 | `builds` table + `site_versions` table | — |
| 2 | `sites` table | — |
| 3 | Export pipeline (build → archive → stream) | Step 1 |
| 4 | `POST /export` endpoint | Step 3 |
| 5 | `GET /builds/:buildId` (status + download) | Step 1 |
| 6 | Publish pipeline (build → snapshot → store) | Step 1, 2 |
| 7 | `POST /publish` endpoint | Step 6 |
| 8 | Hosted site serving (subdomain routing) | Step 7 |
| 9 | Version history + rollback | Step 1, 2, 7 |
| 10 | Custom domain (verify + serve + SSL) | Step 8 |
| 11 | Background jobs | Steps 3, 7, 10 |
| 12 | Rate limiting + quotas | All endpoints |

---

## 13. Out of Scope (Phase 5 Candidates)

- Billing tiers / Stripe integration (unlock more sites, bandwidth, etc.)
- Build minutes / compute quotas
- Team publishing (multiple users triggering builds — workspace membership already handles this, but audit trail of "who published" is Phase 5)
- Edge caching / CDN (serve directly from object store for now)
- Form handling / server-side logic on hosted sites
- Analytics on hosted sites
- Password-protected sites
- Collaborative preview links (share a build before publishing)

---

## 14. Acceptance Criteria

- [ ] A user can export any project in their workspace as a `.zip` file containing a self-contained `index.html` + assets.
- [ ] A user can publish a project to `<workspace-slug>.platform.com` and access it live.
- [ ] Publishing creates an immutable version record. Subsequent publishes increment the version.
- [ ] A user can rollback to any previous version, creating a new version with the old content.
- [ ] A user can add a custom domain, verify it via TXT record, and serve the site from it with HTTPS.
- [ ] A user in workspace A cannot export, publish, or view build history for a project in workspace B — they get 404.
- [ ] Rate limits are enforced per-workspace and per-user with `Retry-After` headers.
- [ ] Unpublishing a site releases its subdomain after 30 days.
- [ ] Cross-workspace access never returns 403 — only 404.
- [ ] Build failures are recorded with an error message and surfaced to the user, not swallowed.
- [ ] Hosted sites are served from a separate origin with their own CSP.
- [ ] The system enforces free-tier quotas with clear error codes.
