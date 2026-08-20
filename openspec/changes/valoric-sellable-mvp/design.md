# Design: Valoric Sellable MVP

> Status: **Draft** · Phase: Specification

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────┐
│                         Browser (jQuery SPA)                         │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐           │
│  │ Landing  │→ │ Recipes  │→ │  Editor  │→ │ Dashboard │           │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘           │
│       ↓              ↓             ↓              ↓                 │
│  ┌─────────────────────────────────────────────────────────┐       │
│  │              Hash Router (app.js)                         │       │
│  └─────────────────────────────────────────────────────────┘       │
└─────────────────────────────────────────────────────────────────────┘
                              │ AJAX (POST JSON)
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│                     PHP API (public/api.php)                         │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐           │
│  │  Auth    │  │ Generate │  │ Projects │  │  Sites   │           │
│  │ (sess/   │  │ (Grammar │  │ (CRUD +  │  │ (publish │           │
│  │  CSRF)   │  │ → Render)│  │  limits) │  │  + host) │           │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘           │
│       ↓              ↓             ↓              ↓                 │
│  ┌─────────────────────────────────────────────────────────┐       │
│  │              Valoric\ Namespace (src/)                    │       │
│  └─────────────────────────────────────────────────────────┘       │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    SQLite (data/valoric.sqlite)                      │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐           │
│  │  users   │  │ projects │  │  sites   │  │ sessions │           │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘           │
└─────────────────────────────────────────────────────────────────────┘
```

## User Journey (Core Loop)

```
1. LANDING PAGE
   → "Build a professional website in seconds"
   → CTA: "Browse Recipes" | "View Pricing"
   
2. RECIPE CATALOG (public, no auth required)
   → 5 curated recipes with thumbnails
   → Each recipe: name, description, tags, archetype
   → Click → Recipe Detail with input form
   
3. RECIPE DETAIL → PREVIEW
   → User enters: business name, tagline, description, email, phone, location
   → Click "Generate Preview" → deterministic render in iframe
   → Viewport switcher: Desktop / Tablet / Mobile
   → States: Empty → Loading → Success / Error
   
4. EDITOR (full parameter control)
   → Left panel: presets, archetype, prompt, generate button
   → Right panel: live iframe preview
   → After generate: parameter panel unlocks
   → Editable: business, tagline, palette, tone, hero, sections, CTA, contact
   → AI refine: text instruction → validated patch → preview
   → Save (auth required) | Export HTML | Copy HTML | View Source
   
5. AUTH GATE (when saving)
   → Register: email + password → auto-login → workspace created
   → Login: email + password → session established
   → Trial: 3 free generations without auth
   
6. DASHBOARD (authenticated)
   → Grid of saved projects
   → "Create New Site" → Editor
   → Click project → Editor with loaded params
   
7. PUBLISH (new — the missing piece)
   → From editor or dashboard: "Publish" button
   → Creates a live site at: {project-slug}.valoric.io
   → One-click, no config
   → Custom domain: user adds domain → DNS verification → SSL
   
8. BILLING (Stripe)
   → Pricing page: Starter $9/mo (3 sites), Pro $29/mo (25 sites), Agency $79/mo (unlimited)
   → "Choose Plan" → Stripe Checkout → Webhook → tier updated
   → Limits enforced at publish time
```

## Data Model (Current + New)

### Existing Tables (already in Database.php)

```sql
-- Already exists:
users (id, email, password_hash, tier, created_at)
sessions (id, user_id, csrf_token, created_at, expires_at)
projects (id, workspace_id, name, params_json, html, created_at, updated_at)
workspaces (id, name, created_at)
```

### New Tables for MVP

```sql
-- Sites: published, hosted websites
CREATE TABLE sites (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL REFERENCES projects(id),
    workspace_id INTEGER NOT NULL REFERENCES workspaces(id),
    slug TEXT NOT NULL UNIQUE,           -- URL-safe project identifier
    custom_domain TEXT UNIQUE,           -- optional custom domain
    domain_verified INTEGER DEFAULT 0,   -- 0=pending, 1=verified
    is_active INTEGER DEFAULT 1,         -- 1=published, 0=unpublished
    html_snapshot TEXT NOT NULL,         -- frozen HTML at publish time
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now'))
);

CREATE INDEX idx_sites_slug ON sites(slug);
CREATE INDEX idx_sites_workspace ON sites(workspace_id);
CREATE INDEX idx_sites_project ON sites(project_id);
CREATE INDEX idx_sites_domain ON sites(custom_domain) WHERE custom_domain IS NOT NULL;

-- Stripe events: idempotency + audit trail
CREATE TABLE stripe_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_id TEXT UNIQUE NOT NULL,       -- Stripe event ID for idempotency
    event_type TEXT NOT NULL,
    payload TEXT NOT NULL,               -- raw JSON
    processed_at TEXT DEFAULT (datetime('now'))
);
```

## Site Hosting Architecture

### Subdomain Routing

```
{project-slug}.valoric.io → public/sites/{slug}/index.html
```

The PHP router serves static files from a `sites/` directory. Each published site gets its own subdirectory with a self-contained `index.html` (inline CSS, no external dependencies beyond CDN assets).

### Publish Flow

```
1. User clicks "Publish" in editor
2. Frontend: POST /api.php action=project-publish
3. Backend:
   a. Auth check + CSRF
   b. Tier limit check (count sites in workspace vs tier limit)
   c. Generate slug from project name (URL-safe, unique)
   d. Render final HTML with current params
   e. Write to public/sites/{slug}/index.html
   f. Insert record in sites table
   g. Return { url: "https://{slug}.valoric.io" }
4. Frontend: redirect to live URL or show success with link
```

### Unpublish Flow

```
1. User clicks "Unpublish" in dashboard
2. Backend: set is_active=0, optionally archive files
3. Site returns 404 or "unpublished" page
```

## Tier Limits (Enforced at Publish)

| Tier | Sites | Custom Domains | Price |
|------|-------|----------------|-------|
| Free (trial) | 0 (export only) | No | $0 |
| Starter | 3 | 1 per site | $9/mo |
| Pro | 25 | 3 per site | $29/mo |
| Agency | Unlimited | Unlimited | $79/mo |

## Stripe Integration (New Endpoints)

### Checkout Session (exists, needs webhook)

```
POST /api.php action=subscribe tier=pro
→ Stripe Checkout Session
→ Redirect to Stripe
→ Stripe redirects back to #/dashboard
→ Webhook fires → update user.tier
```

### Webhook Handler (NEW)

```
POST /api.php action=stripe-webhook
→ Verify signature
→ Handle: checkout.session.completed, customer.subscription.updated, customer.subscription.deleted
→ Update user.tier in database
→ Record event for idempotency
```

## API Endpoints (New for MVP)

| Action | Method | Auth | Description |
|--------|--------|------|-------------|
| `project-publish` | POST | Yes + CSRF | Publish a project to a live URL |
| `project-unpublish` | POST | Yes + CSRF | Unpublish a live site |
| `site-get` | POST | Yes + CSRF | Get site details for a project |
| `site-list` | POST | Yes + CSRF | List all published sites in workspace |
| `site-update` | POST | Yes + CSRF | Update site (re-publish with new content) |
| `stripe-webhook` | POST | Stripe sig | Handle Stripe events |
| `workspace-get` | POST | Yes + CSRF | Get workspace with tier info + site count |

## Frontend Views (New/Updated)

### Editor — Publish Button

Add to the editor's action bar:
- "Publish" button (visible when project is saved)
- Shows current URL if already published
- "Unpublish" option in dashboard

### Dashboard — Site Management

- Each project card shows: "Published at {url}" or "Not published"
- "Publish" / "Unpublish" actions per project
- Site count indicator: "3 / 25 sites used"

### New View: Site Detail

- Shows live URL, custom domain settings
- "Visit Site" button
- "Re-publish" button (re-renders and updates)
- Custom domain input + verification instructions

## Security Considerations

1. **Slug uniqueness**: Enforced at DB level + application level
2. **HTML sanitization**: Already handled by DocumentRenderer (all output escaped)
3. **Site isolation**: Each site is a separate directory, no cross-site scripting
4. **Stripe webhook**: Signature verification required
5. **Rate limiting**: Already exists, extend to publish actions
6. **CSRF**: All state-changing endpoints require CSRF token

## Deployment

### Target: Fly.io (already configured)

- `fly.toml` exists with app name "valoric"
- Dockerfile exists with PHP 8.4 + nginx + SQLite
- Persistent volume for `data/` directory
- Need: deploy + configure domain + SSL

### Environment Variables (production)

```
APP_ENV=production
APP_SECRET=<random>
DB_PATH=/app/data/valoric.sqlite
STRIPE_SECRET_KEY=sk_live_...
STRIPE_PUBLISHABLE_KEY=pk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_PRICE_STARTER=price_...
STRIPE_PRICE_PRO=price_...
STRIPE_PRICE_AGENCY=price_...
APP_URL=https://valoric.io
```

### DNS

- `valoric.io` → Fly.io app
- `*.valoric.io` → wildcard CNAME to Fly.io (for site subdomains)
- Custom domains → user configures CNAME → verified via API

## Migration from Current State

The current codebase already has:
- Full auth (register/login/logout/sessions)
- Grammar engine + recipe catalog
- Site generator + document renderer
- Editor with parameter panel + live preview
- Project CRUD (save/load/list/delete)
- Stripe checkout session creation
- Tier limits in Project class
- Trial system (3 free generations)
- Command palette, keyboard shortcuts
- Viewport switching, export, copy HTML, view source

What needs to be built:
1. **Sites table + publish/unpublish API** (the core missing piece)
2. **Site serving from slug subdomains** (router update)
3. **Stripe webhook handler** (to activate subscriptions)
4. **Publish UI in editor + dashboard** (frontend)
5. **Custom domain support** (DNS verification + serving)
6. **Tier limit enforcement at publish** (backend check)
7. **Deployment** (Fly.io + domain + SSL)
8. **Visual polish** (recipe thumbnails, empty states, loading states)
