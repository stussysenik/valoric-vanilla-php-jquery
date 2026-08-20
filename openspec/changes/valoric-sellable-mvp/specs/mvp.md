# Spec: Valoric Sellable MVP — Technical Requirements

> Status: **Draft** · Phase: Implementation Ready

---

## 0. Current State Assessment

The codebase already has significant infrastructure:

**Backend (exists)**:
- Full auth (register/login/logout/sessions/CSRF) ✓
- Grammar engine + recipe catalog (5 recipes) ✓
- Site generator + document renderer ✓
- Project CRUD with workspace scoping ✓
- Stripe checkout session creation ✓
- Tier limits in `Project::TIER_LIMITS` ✓
- Rate limiting ✓
- Phase 4 schema in `Database.php` (sites, builds, site_versions tables) ✓

**Frontend (exists)**:
- jQuery SPA with hash routing ✓
- Landing, Catalog, Editor, Dashboard, Projects views ✓
- Recipe preview with iframe ✓
- Parameter panel with live editing ✓
- AI refine (BYOK) ✓
- Viewport switching ✓
- Export/Copy/View Source ✓
- Command palette ✓
- Trial system (3 free generations) ✓
- Pricing page with Stripe buttons ✓
- Settings modal for API key ✓
- Cookie consent banner ✓
- Keyboard shortcuts ✓

**Deployment (exists)**:
- Dockerfile ✓
- docker-compose.yml ✓
- fly.toml ✓
- railway.json ✓

**What's MISSING (the gap to sellable MVP)**:

1. **Site model + publish/unpublish logic** — tables exist, no PHP class
2. **API actions for publishing** — no handlers in api.php
3. **Stripe webhook handler** — no endpoint to receive events
4. **Subdomain site serving** — router doesn't serve published sites
5. **Publish UI** — no publish button in editor or dashboard
6. **Alpine.js integration** — currently all jQuery, needs reactive components
7. **Visual polish** — recipe thumbnails, empty states, loading states, animations
8. **Actual deployment** — not deployed to Fly.io yet
9. **Stripe live mode** — needs real Stripe keys + webhook config

---

## 1. Frontend Stack Discipline

### 1.1 Alpine.js Integration

**Why**: jQuery handles event binding and AJAX well. But reactive UI state (modals, toasts, toggles, transitions) is cleaner and more maintainable with Alpine. Both coexist.

**Load Order** (in `public/index.php`):
```html
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<script src="assets/app.js"></script>
```

**Usage rules**:
- **Alpine owns**: modal open/close, toast visibility, loading spinners, tab toggles, form validation feedback, section pill active states
- **jQuery owns**: routing, AJAX calls, iframe rendering, hashchange, keyboard shortcuts, catalog/editor logic
- **NEVER mix**: don't use jQuery to toggle classes that Alpine controls via `x-show` / `x-bind`
- **Alpine `x-data`** components are factory functions defined in `app.js`

**Components to build with Alpine**:

| Component | Alpine Responsibility | Current jQuery |
|-----------|----------------------|----------------|
| Settings modal | `x-show` + `x-transition` | `$('#modal').toggleClass('dn')` |
| Register prompt modal | `x-show` + backdrop click | `$('#modal').toggleClass('dn')` |
| View source modal | `x-show` | jQuery class toggle |
| Command palette | `x-show` + `x-model` search | jQuery input event |
| Toast notifications | `x-show` + auto-dismiss timer | `setTimeout()` + class toggle |
| Loading states | `x-show` + `x-cloak` | `.toggleClass('dn')` |
| Section pill active | `:class` conditional | `.addClass('active')` |
| Publish button state | `x-show` spinner + URL display | N/A (new) |
| Form validation errors | `:class` for error borders | Manual error toggling |

### 1.2 UnoCSS Discipline

**Source of truth**: `uno.config.mjs` → `public/assets/uno.css` (compiled)

**Current config**:
```js
presetUno() + presetAttributify()
theme.colors: brand, ink, muted, canvas, surface, success, danger, accent, accent-glow
```

**Usage rules**:
1. **UnoCSS for token-driven utilities**: `bg-brand`, `text-accent-glow`, `shadow-card`, `rounded-control`
2. **Tachyons for layout/spacing**: `pa3`, `mw8`, `flex`, `center`, `pv5`
3. **CSS custom properties in `style.css`**: design tokens referenced by both UnoCSS config and hand-written CSS
4. **Attributify mode**: use `bg="brand"` as alternative to `bg-brand` where it improves readability
5. **Build**: `npm run build:css` → `public/assets/uno.css`
6. **Load**: `<link rel="stylesheet" href="assets/uno.css">` in `index.php`

**Forbidden**:
- Hardcoded hex colors in HTML/JS (use `bg-brand`, `text-muted`, token classes)
- One-off spacing values (use Tachyons scale)
- Inline `style=""` for visual properties
- New visual values not in the DESIGN.md token contract

### 1.3 Tachyons Integration

**Source**: CDN `https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css`

**Categories**:
- Layout: `flex`, `flex-wrap`, `justify-between`, `items-center`, `mw8`, `center`
- Spacing: `pa2/3/4`, `ma0`, `mb1/2/3`, `mt1`, `ph3`, `pv2/5`
- Typography: `f1-f7`, `fw6/7`, `lh-title/copy`, `tracked`, `tracked-mega`
- Display: `dn`, `db`, `dib`
- Colors: `bg-near-white`, `bg-white`, `dark-gray`, `gray`, `white`
- Borders: `ba`, `br2/3`, `br-pill`, `b--light-gray`, `bw1/2`
- Responsive: `-ns`, `-m`, `-l` suffixes

### 1.4 CSS Architecture

```
style.css sections:
1. :root custom properties (design tokens from DESIGN.md)
2. Base resets (body, headings, links, focus states)
3. Component classes (.valoric-modal-backdrop, .pricing-card, .recipe-card, etc.)
4. State classes (.loading, .error, .success)
5. Animation keyframes
6. Responsive overrides (mobile-first)
```

---

## 2. Backend: Sites & Publishing

### 2.1 Existing Schema (DO NOT MODIFY)

The `Database.php::initPhase4Schema()` already creates:

**`sites` table**:
```sql
id TEXT PRIMARY KEY,              -- site-{hex32}
workspace_id INTEGER NOT NULL,
project_id INTEGER NOT NULL,
subdomain TEXT NOT NULL UNIQUE,
custom_domain TEXT UNIQUE,
custom_domain_verified INTEGER DEFAULT 0,
current_version INTEGER DEFAULT 0,
published_by INTEGER NOT NULL,
status TEXT DEFAULT "active",     -- active | suspended | deleted
created_at INTEGER NOT NULL,      -- unix timestamp
updated_at INTEGER NOT NULL
```

**`builds` table**:
```sql
id TEXT PRIMARY KEY,              -- build-{hex32}
workspace_id INTEGER NOT NULL,
project_id INTEGER NOT NULL,
triggered_by INTEGER NOT NULL,
type TEXT NOT NULL,               -- export | publish
status TEXT DEFAULT "pending",    -- pending | building | completed | failed
storage_key TEXT,                 -- file path for build artifacts
error_message TEXT,
created_at INTEGER NOT NULL,
completed_at INTEGER
```

**`site_versions` table**:
```sql
id TEXT PRIMARY KEY,              -- sv-{hex32}
site_id TEXT NOT NULL,
version INTEGER NOT NULL,         -- 1, 2, 3... per site
build_id TEXT NOT NULL,
storage_key TEXT NOT NULL,        -- file path for version files
manifest TEXT NOT NULL,           -- JSON: { "files": [...], "entry": "index.html" }
published_by INTEGER NOT NULL,
created_at INTEGER NOT NULL,
UNIQUE(site_id, version)
```

### 2.2 New Table: `stripe_events`

```sql
CREATE TABLE IF NOT EXISTS stripe_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_id TEXT UNIQUE NOT NULL,       -- Stripe event ID for idempotency
    event_type TEXT NOT NULL,
    payload TEXT NOT NULL,
    processed_at TEXT DEFAULT (datetime('now'))
);
```

Add to `Database.php::initSchema()` after `initPhase4Schema()`.

### 2.3 New PHP Class: `src/Site.php`

```php
class Site {
    private PDO $db;
    
    /**
     * Publish a project. Creates site + build + version records.
     * Returns: ['site_id' => ..., 'subdomain' => ..., 'url' => ...]
     */
    public function publish(int $projectId, int $workspaceId, int $userId, string $html): array;
    
    /**
     * Unpublish a site (soft delete).
     */
    public function unpublish(string $siteId, int $workspaceId): bool;
    
    /**
     * Update a published site with new HTML (creates new version).
     */
    public function update(string $siteId, int $workspaceId, int $userId, string $html): array;
    
    /**
     * Get site by subdomain (for router).
     */
    public function getBySubdomain(string $subdomain): ?array;
    
    /**
     * Get site by project ID.
     */
    public function getByProject(int $projectId, int $workspaceId): ?array;
    
    /**
     * List all sites in a workspace.
     */
    public function listForWorkspace(int $workspaceId): array;
    
    /**
     * Count active sites in a workspace.
     */
    public function countActive(int $workspaceId): int;
    
    /**
     * Generate a unique subdomain from project name.
     */
    public static function generateSubdomain(string $name, PDO $db): string;
    
    /**
     * Write HTML to public sites directory.
     */
    public static function writeSiteFiles(string $subdomain, string $html): string;
    
    /**
     * Get the public URL for a site.
     */
    public static function getUrl(string $subdomain): string;
}
```

### 2.4 New API Actions (add to api.php switch)

#### `project-publish`
```
POST /api.php
Body: { action: "project-publish", project_id: 123 }
```

**Handler logic**:
1. Auth + CSRF check
2. Load project (ownership via workspace_id)
3. Tier limit: `Site::countActive(workspace_id)` vs `Project::TIER_LIMITS[user.tier]`
4. Generate subdomain from project name (URL-safe, unique)
5. Create build record (type=publish, status=building)
6. Render HTML: `$generator->render($project->params)`
7. Write files: `Site::writeSiteFiles($subdomain, $html)` → `public/sites/{subdomain}/index.html`
8. Create site record (status=active)
9. Create site_version record (version=1, manifest with file list)
10. Update build status=completed
11. Return: `{ site_id: "...", subdomain: "my-project", url: "https://my-project.valoric.io" }`

#### `project-unpublish`
```
POST /api.php
Body: { action: "project-unpublish", project_id: 123 }
```

**Handler logic**:
1. Auth + CSRF + ownership
2. Find site by project_id
3. UPDATE sites SET status="deleted", updated_at=now()
4. Rename `public/sites/{subdomain}/` to `public/sites/_archive/{subdomain}-{timestamp}/`
5. Return `{ ok: true }`

#### `site-get`
```
POST /api.php
Body: { action: "site-get", project_id: 123 }
```

#### `site-list`
```
POST /api.php
Body: { action: "site-list" }
```

#### `site-update` (re-publish)
```
POST /api.php
Body: { action: "site-update", project_id: 123 }
```

Same as publish but: finds existing site, creates new version (N+1), overwrites files, increments `current_version`.

#### `stripe-webhook`
```
POST /api.php
Body: <raw Stripe payload>
Headers: Stripe-Signature: <sig>
```

**Handler logic**:
1. Verify signature: `Billing::handleWebhook($payload, $sigHeader)`
2. Check idempotency: `SELECT id FROM stripe_events WHERE event_id = ?`
3. Process by type:
   - `checkout.session.completed`: extract customer + price → find user → update `users.tier`
   - `customer.subscription.updated`: update tier from new price
   - `customer.subscription.deleted`: set tier to 'free'
4. INSERT into `stripe_events`
5. Return `{ ok: true }`

### 2.5 Router Update

Add to `public/router.php` before existing routes:

```php
// ── Published Site Serving ────────────────────────────────────────────────
$host = $_SERVER['HTTP_HOST'] ?? '';
if (preg_match('#^([a-z0-9][a-z0-9-]{1,61}[a-z0-9])\.valoric\.io$#', $host, $matches)) {
    $subdomain = $matches[1];
    $filePath = __DIR__ . '/sites/' . $subdomain . '/index.html';
    if (file_exists($filePath)) {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: index, follow');
        readfile($filePath);
        exit;
    }
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Site Not Found</title></head><body>'
        . '<h1>Site not found</h1><p>This Valoric site is no longer available.</p>'
        . '<p><a href="/">Build your own →</a></p></body></html>';
    exit;
}

// Also serve static assets from site subdirectories
if (preg_match('#^/sites/([a-z0-9-]+)/(.+)$#', $uri, $matches)) {
    $file = __DIR__ . '/sites/' . $matches[1] . '/' . $matches[2];
    if (file_exists($file) && is_file($file)) {
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $mimeTypes = ['html'=>'text/html','css'=>'text/css','js'=>'application/javascript','png'=>'image/png','jpg'=>'image/jpeg','svg'=>'image/svg+xml','ico'=>'image/x-icon','woff2'=>'font/woff2'];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        readfile($file);
        exit;
    }
}
```

### 2.6 Tier Limit Enforcement

Add to `Project.php`:

```php
public function canPublish(int $userId, int $workspaceId): bool
{
    $tier = $this->getUserTier($userId);
    $limit = self::TIER_LIMITS[$tier] ?? 0;
    if ($limit === PHP_INT_MAX) return true;
    $site = new Site();
    return $site->countActive($workspaceId) < $limit;
}

public function getUserTier(int $userId): string
{
    $stmt = $this->db->prepare('SELECT tier FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user['tier'] ?? 'starter';
}
```

### 2.7 Stripe Webhook in Billing.php

Extend `Billing.php`:

```php
public function handleWebhook(string $payload, string $sigHeader): ?array
{
    if (!$this->isEnabled()) return null;
    $secret = $this->config['stripe_webhook_secret'] ?? '';
    if (!$secret) return null;
    
    try {
        $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $secret);
    } catch (\Exception $e) {
        return null;
    }
    
    return ['type' => $event->type, 'data' => $event->data->toArray()];
}

public function priceIdToTier(string $priceId): ?string
{
    $tiers = ['starter', 'pro', 'agency'];
    foreach ($tiers as $tier) {
        if (($this->config["stripe_price_{$tier}"] ?? '') === $priceId) {
            return $tier;
        }
    }
    return null;
}
```

---

## 3. Frontend: Alpine.js Components

### 3.1 Global Alpine Component

```javascript
// app.js — Alpine factory
document.addEventListener('alpine:init', () => {
    Alpine.data('valoric', () => ({
        // State
        modalSettings: false,
        modalRegister: false,
        modalViewSource: false,
        modalCommandPalette: false,
        toastVisible: false,
        toastMessage: '',
        toastTimer: null,
        sourceCode: '',
        isLoading: false,
        
        // Methods
        openSettings() { this.modalSettings = true; },
        closeSettings() { this.modalSettings = false; },
        openRegister() { this.modalRegister = true; },
        closeRegister() { this.modalRegister = false; },
        openSource(html) { this.sourceCode = html; this.modalViewSource = true; },
        closeSource() { this.modalViewSource = false; },
        openCommandPalette() { this.modalCommandPalette = true; this.$nextTick(() => $('#cmd-search').focus()); },
        closeCommandPalette() { this.modalCommandPalette = false; },
        showToast(msg, duration = 2200) {
            this.toastMessage = msg;
            this.toastVisible = true;
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => { this.toastVisible = false; }, duration);
        },
        init() {
            // Close modals on Escape
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.modalSettings = false;
                    this.modalRegister = false;
                    this.modalViewSource = false;
                    this.modalCommandPalette = false;
                }
            });
        }
    }));
});
```

### 3.2 HTML Integration

Wrap `<body>` content with Alpine root:
```html
<body class="bg-near-white dark-gray sans-serif" x-data="valoric">
```

Modal usage:
```html
<div x-show="modalSettings" 
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="valoric-modal-backdrop fixed inset-0 z-50"
     x-cloak>
    <div class="valoric-modal-card bg-white pa4" @click.outside="modalSettings = false">
        <!-- content -->
    </div>
</div>
```

Toast usage:
```html
<div x-show="toastVisible"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="valoric-toast fixed bottom-2 right-2 z-50 bg-dark-gray white ph3 pv2 br2 shadow-2"
     x-cloak>
    <span x-text="toastMessage" class="f6 fw5"></span>
</div>
```

### 3.3 Editor — Publish Button

Add to editor action bar (after Export button):
```html
<button id="btn-publish" 
        x-show="publishState.isPublished"
        @click="unpublish()"
        class="f6 w-50 link dim br2 ba bw1 ph3 pv2 ml1 bg-white dark-gray pointer fw6">
    Unpublish
</button>
<button id="btn-publish-action" 
        x-show="!publishState.isPublished"
        @click="publish()"
        :disabled="publishState.isPublishing"
        class="f6 w-50 link dim br2 ba bw1 ph3 pv2 ml1 bg-accent white border-accent pointer fw6">
    <span x-show="!publishState.isPublishing">Publish</span>
    <span x-show="publishState.isPublishing">Publishing...</span>
</button>
<div x-show="publishState.isPublished" class="f7 green mt2">
    Live: <a :href="publishState.url" target="_blank" class="link dim green underline" x-text="publishState.url"></a>
</div>
```

Publish component:
```javascript
function publishComponent() {
    return {
        isPublished: false,
        url: '',
        subdomain: '',
        isPublishing: false,
        
        async init(projectId) {
            if (!projectId) return;
            // Check if already published
            const res = await $.post('api.php', JSON.stringify({
                action: 'site-get', project_id: projectId
            }));
            if (res.site && res.site.status === 'active') {
                this.isPublished = true;
                this.url = res.site.url;
                this.subdomain = res.site.subdomain;
            }
        },
        
        async publish() {
            this.isPublishing = true;
            const res = await $.post('api.php', JSON.stringify({
                action: 'project-publish', projectId: currentProjectId
            }));
            if (res.error) {
                alert(res.error);
            } else {
                this.isPublished = true;
                this.url = res.url;
                this.subdomain = res.subdomain;
            }
            this.isPublishing = false;
        },
        
        async unpublish() {
            await $.post('api.php', JSON.stringify({
                action: 'project-unpublish', projectId: currentProjectId
            }));
            this.isPublished = false;
        }
    };
}
```

### 3.4 Sites Management View

New route `#/sites` (or tab in dashboard):
- List all published sites with URLs
- Visit button (opens new tab)
- Re-publish button (updates HTML)
- Unpublish button
- Custom domain input (future)

---

## 4. Visual Quality Requirements

### 4.1 Recipe Thumbnails

**Approach**: Server-side SVG generation based on recipe palette + archetype.

New API action:
```
POST /api.php action=recipe-thumbnail recipe_id=bistro-signal
→ Returns SVG string
```

The SVG shows:
- Color palette swatch (primary, secondary, accent)
- Abstract section layout (rectangles representing hero, about, features, etc.)
- Recipe name as text

File: `public/api.php` → `handleRecipeThumbnail()`.

### 4.2 Loading States

**Skeleton screens** for:
- Dashboard project cards (3 skeleton cards while loading)
- Recipe catalog (3 skeleton cards)
- Recipe preview area (skeleton of a website)

CSS skeleton animation:
```css
.skeleton {
    background: linear-gradient(90deg, var(--color-surface) 25%, var(--color-canvas) 50%, var(--color-surface) 75%);
    background-size: 200% 100%;
    animation: skeleton-loading 1.5s infinite;
}
@keyframes skeleton-loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
```

### 4.3 Empty States

Every list view needs:
- Icon or illustration
- Clear message
- CTA button

### 4.4 Animations

- Modal fade + scale (Alpine `x-transition`)
- Toast slide up + fade (Alpine `x-transition`)
- Viewport switch: smooth width transition on preview container
- Publish success: checkmark animation
- Section pill toggle: color transition

### 4.5 Responsive Breakpoints

| Breakpoint | Width | Layout |
|-----------|-------|--------|
| Mobile | < 768px | Single column, sidebar collapses to bottom sheet |
| Tablet | 768-1024px | 2-col grid, sidebar visible |
| Desktop | > 1024px | 3-col grid, full sidebar |

---

## 5. Deployment

### 5.1 Fly.io (Primary)

**Steps**:
```bash
# Create app + volume
flyctl apps create valoric
flyctl volumes create valoric_data --size 1 --region iad

# Set secrets
flyctl secrets set APP_ENV=production
flyctl secrets set APP_SECRET=$(openssl rand -hex 32)
flyctl secrets set STRIPE_SECRET_KEY=sk_live_...
flyctl secrets set STRIPE_PUBLISHABLE_KEY=pk_live_...
flyctl secrets set STRIPE_WEBHOOK_SECRET=whsec_...
flyctl secrets set STRIPE_PRICE_STARTER=price_...
flyctl secrets set STRIPE_PRICE_PRO=price_...
flyctl secrets set STRIPE_PRICE_AGENCY=price_...

# Deploy
flyctl deploy

# Add domains (after DNS configured)
flyctl domains add valoric.io
flyctl domains add *.valoric.io
```

### 5.2 DNS Configuration

At domain registrar:
```
A     valoric.io       → Fly.io IPv4
AAAA  valoric.io       → Fly.io IPv6  
CNAME *.valoric.io     → valoric.fly.dev
```

### 5.3 Stripe Configuration

1. Create products + prices in Stripe Dashboard
2. Set up webhook endpoint: `https://valoric.io/api.php?action=stripe-webhook`
3. Subscribe to events: `checkout.session.completed`, `customer.subscription.updated`, `customer.subscription.deleted`
4. Copy webhook secret → Fly.io secret

### 5.4 Environment Variables

```
APP_ENV=production
APP_SECRET=<random 64-char hex>
DB_PATH=/app/data/valoric.sqlite
STRIPE_SECRET_KEY=sk_live_...
STRIPE_PUBLISHABLE_KEY=pk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_PRICE_STARTER=price_...
STRIPE_PRICE_PRO=price_...
STRIPE_PRICE_AGENCY=price_...
APP_URL=https://valoric.io
SITES_DOMAIN=valoric.io
```

### 5.5 Health Check

Already configured in fly.toml:
```toml
[[http_service.checks]]
  grace_period = "10s"
  interval = "30s"
  method = "get"
  path = "/"
  timeout = "5s"
```

---

## 6. Testing

### 6.1 Backend (PHPUnit)

- `SiteTest::testPublish()` — full publish flow
- `SiteTest::testSubdomainUniqueness()` — collision handling
- `SiteTest::testUnpublish()` — deactivation
- `SiteTest::testRePublish()` — version increment
- `SiteTest::testTierLimitEnforcement()` — cannot exceed limit
- `SiteTest::testWebhookIdempotency()` — duplicate event ignored
- `SiteTest::testWebhookTierUpdate()` — checkout → tier change

### 6.2 Integration

- Full flow: register → generate → save → publish → visit live URL → unpublish → 404
- Stripe: checkout → webhook → tier updated → publish allowed (Stripe CLI test)

### 6.3 Manual QA

- All views at 320px, 768px, 1280px
- All modals open/close via Alpine
- Toast appears for all actions
- Command palette (⌘K) works
- Keyboard shortcuts all functional
- Export produces valid HTML
- Published site matches preview exactly

---

## 7. Pre-Launch Checklist

- [ ] Landing page: value prop + CTA + pricing preview
- [ ] Recipe catalog: thumbnails, descriptions, tags
- [ ] Recipe preview: works without auth
- [ ] Editor: generate → edit → save → publish → live URL
- [ ] Dashboard: project grid + publish status
- [ ] Pricing page: Stripe buttons → checkout → webhook → tier active
- [ ] Published site: loads at subdomain, matches preview, responsive
- [ ] Alpine: all modals, toasts, transitions working
- [ ] UnoCSS: all token classes working, no hardcoded colors
- [ ] Tachyons: layout responsive at all breakpoints
- [ ] HTTPS: app + all subdomains
- [ ] SEO: title tags, meta descriptions on published sites
- [ ] Error handling: 404, 500, rate limits, network failures
- [ ] Analytics: at least basic pageview tracking (optional)
