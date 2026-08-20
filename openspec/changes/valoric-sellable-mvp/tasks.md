# Tasks: Valoric Sellable MVP

> Status: **Ready to Implement** · Estimate: 3-5 days focused work

---

## Phase 1: Backend — Sites & Publishing

### 1.1 Database (1 hour)
- [ ] Add `stripe_events` table to `Database.php::initSchema()`
- [ ] Verify existing `sites`, `builds`, `site_versions` tables are correct
- [ ] Add index: `idx_stripe_events_event_id` on `stripe_events(event_id)`
- [ ] Test: `php -r "require 'vendor/autoload.php'; Valoric\Database::connection();"` — no errors

### 1.2 Site Model (3 hours)
- [ ] Create `src/Site.php` with methods:
  - `publish(int $projectId, int $workspaceId, int $userId, string $html): array`
  - `unpublish(string $siteId, int $workspaceId): bool`
  - `update(string $siteId, int $workspaceId, int $userId, string $html): array`
  - `getBySubdomain(string $subdomain): ?array`
  - `getByProject(int $projectId, int $workspaceId): ?array`
  - `listForWorkspace(int $workspaceId): array`
  - `countActive(int $workspaceId): int`
  - `static generateSubdomain(string $name): string`
  - `static writeSiteFiles(string $subdomain, string $html): string`
  - `static getUrl(string $subdomain): string`
- [ ] Write PHPUnit tests for all methods
- [ ] Test subdomain collision handling: "My Project" → "my-project", "my-project-2", etc.
- [ ] Test file writing to `public/sites/{subdomain}/index.html`

### 1.3 API Actions (3 hours)
- [ ] Add `project-publish` handler in `api.php` switch
- [ ] Add `project-unpublish` handler
- [ ] Add `site-get` handler
- [ ] Add `site-list` handler
- [ ] Add `site-update` handler (re-publish)
- [ ] Wire all to `$auth->currentUserId()` and `$auth->currentWorkspaceId()`
- [ ] Add CSRF check for all state-changing actions
- [ ] Add tier limit check in publish handler
- [ ] Return consistent JSON: `{ site_id, subdomain, url }` on success, `{ error }` on failure

### 1.4 Tier Limit Enforcement (1 hour)
- [ ] Add `canPublish()` to `Project.php`
- [ ] Add `getUserTier()` helper to `Project.php`
- [ ] Use in publish handler: `if (!$project->canPublish($userId, $workspaceId))` → 402 error
- [ ] Return message: `"Publish limit reached. Upgrade to Pro for 25 sites."`

### 1.5 Stripe Webhook (2 hours)
- [ ] Add `handleWebhook()` method to `Billing.php` (verify signature)
- [ ] Add `priceIdToTier()` method to `Billing.php`
- [ ] Add `stripe-webhook` handler in `api.php`:
  - Read raw POST body
  - Get `Stripe-Signature` header
  - Call `$billing->handleWebhook()`
  - Check idempotency in `stripe_events` table
  - Process: `checkout.session.completed` → update tier
  - Process: `customer.subscription.updated` → update tier
  - Process: `customer.subscription.deleted` → set tier to 'starter'
  - Record event in `stripe_events`
- [ ] Add `stripe-webhook` to `$csrfExempt` actions (Stripe signs its own payloads)
- [ ] Test with Stripe CLI: `stripe listen --forward-to localhost:8033/api.php`

### 1.6 Router Update (1 hour)
- [ ] Add subdomain detection in `public/router.php`
- [ ] Pattern: `{subdomain}.valoric.io` → serve from `public/sites/{subdomain}/index.html`
- [ ] Pattern: `/sites/{subdomain}/{file}` → serve static asset
- [ ] Handle 404: friendly "Site not found" page
- [ ] Verify existing API routing still works

---

## Phase 2: Frontend — Alpine.js Integration

### 2.1 Setup (1 hour)
- [ ] Add Alpine.js CDN script to `public/index.php` (with `defer` attribute)
- [ ] Add `x-data="valoric"` to `<body>` tag
- [ ] Add `[x-cloak] { display: none !important; }` to `style.css`
- [ ] Verify load order: jQuery → Alpine → app.js
- [ ] Test no console errors

### 2.2 Global Alpine Component (2 hours)
- [ ] Create `valoric` Alpine factory in `app.js`
- [ ] State: `modalSettings`, `modalRegister`, `modalViewSource`, `modalCommandPalette`
- [ ] State: `toastVisible`, `toastMessage`
- [ ] Methods: `openSettings()`, `closeSettings()`, `showToast()`, `openSource()`
- [ ] Method: `init()` — close all modals on Escape key
- [ ] Update all modal toggle calls to use Alpine state

### 3.3 Migrate Modals to Alpine (2 hours)
- [ ] Settings modal: `x-show="modalSettings"` + `@click.outside="modalSettings = false"`
- [ ] Register prompt modal: same pattern
- [ ] View source modal: `x-show="modalViewSource"`
- [ ] Cookie banner: already in HTML, move to Alpine state
- [ ] Add transitions: `x-transition` for fade effects
- [ ] Remove all jQuery `$('#modal').toggleClass('dn')` for migrated modals

### 3.4 Toast System (1 hour)
- [ ] Replace `showToast()` jQuery implementation with Alpine
- [ ] `x-show="toastVisible"` with enter/leave transitions
- [ ] Auto-dismiss via `setTimeout` in Alpine method
- [ ] Update all `showToast()` calls (they should work unchanged)

### 3.5 Loading States (1 hour)
- [ ] Add `x-show="isLoading"` + `x-cloak` for loading overlays
- [ ] Generate button: Alpine spinner while generating
- [ ] Publish button: Alpine spinner while publishing
- [ ] Skeleton screens: CSS-only, shown during initial data load

### 3.6 Publish UI in Editor (2 hours)
- [ ] Add "Publish" button to editor action bar
- [ ] Alpine-powered publish component with states: idle, publishing, published
- [ ] Show live URL after publish
- [ ] "Unpublish" option when published
- [ ] "Visit Site" link opens new tab
- [ ] Error handling: show toast on failure
- [ ] Check existing publish state on project load

### 3.7 Sites Management View (1 hour)
- [ ] Add `#/sites` route to router (or tab in dashboard)
- [ ] List all published sites with: subdomain, URL, project name, status
- [ ] "Visit" button per site
- [ ] "Re-publish" button per site
- [ ] "Unpublish" button per site
- [ ] Empty state: "No published sites yet"

---

## Phase 3: UnoCSS & Visual Polish

### 3.1 UnoCSS Audit (1 hour)
- [ ] Search for hardcoded hex colors in HTML strings in `app.js`
- [ ] Replace with token classes: `bg-brand`, `text-muted`, `text-accent-glow`
- [ ] Search for inline `style=` attributes → replace with classes
- [ ] Verify `uno.config.mjs` tokens match `style.css` custom properties
- [ ] Run `npm run build:css` → verify `uno.css` generated
- [ ] Verify `uno.css` is loaded in `index.php` (before `style.css`)

### 3.2 Recipe Thumbnails (2 hours)
- [ ] Add `recipe-thumbnail` API action
- [ ] Generate SVG based on recipe palette + archetype
- [ ] Show in catalog cards (replace or supplement description)
- [ ] SVG shows: palette swatches + abstract section layout + recipe name
- [ ] Cache: generate once, save to `public/thumbs/{recipe-id}.svg`

### 3.3 Loading States & Skeletons (1 hour)
- [ ] Add `.skeleton` CSS class with shimmer animation
- [ ] Dashboard: 3 skeleton cards while loading projects
- [ ] Catalog: 3 skeleton cards while loading recipes
- [ ] Editor: skeleton for empty preview state
- [ ] Generate button: spinner while generating

### 3.4 Empty States (1 hour)
- [ ] Dashboard: "No sites created yet" + CTA button
- [ ] Projects: "No matching projects found"
- [ ] Sites: "No published sites yet" + "Publish your first site"
- [ ] Recipe catalog: "No recipes available" (shouldn't happen but safe)
- [ ] All empty states: icon + message + action button

### 3.5 Animations (1 hour)
- [ ] Modal transitions: `x-transition` (already done in Alpine migration)
- [ ] Toast transitions: slide up + fade
- [ ] Viewport switch: smooth width transition on `#preview-container`
- [ ] Publish success: brief checkmark animation on button
- [ ] Section pill toggle: color transition

### 3.6 Responsive Testing (1 hour)
- [ ] Test all views at 320px (iPhone SE)
- [ ] Test all views at 768px (iPad)
- [ ] Test all views at 1440px (desktop)
- [ ] Editor sidebar: collapses to horizontal bar on mobile
- [ ] Recipe cards: 1 col mobile, 2 col tablet, 3 col desktop
- [ ] Dashboard grid: responsive columns
- [ ] Modals: full-screen on mobile, centered card on desktop

---

## Phase 4: Integration & Testing

### 4.1 End-to-End Flow Test (1 hour)
- [ ] Landing → Browse Recipes → Select Recipe → Fill Form → Preview ✓
- [ ] Editor: Generate → Edit Params → Save → Export ✓
- [ ] Register → Login → Dashboard → Generate → Save ✓
- [ ] Publish → Visit Live URL → Verify HTML matches ✓
- [ ] Unpublish → Verify 404 ✓
- [ ] Stripe checkout → Webhook → Tier update → Publish allowed ✓

### 4.2 Cross-Browser Test (30 min)
- [ ] Chrome, Firefox, Safari
- [ ] Mobile Safari (iOS)
- [ ] Mobile Chrome (Android)

### 4.3 Security Check (30 min)
- [ ] CSRF token on all state-changing endpoints
- [ ] Stripe webhook signature verification
- [ ] Slug injection prevention (alphanumeric + hyphens only)
- [ ] HTML escaping in published sites (already in DocumentRenderer)
- [ ] Rate limiting on publish actions (inherit from existing)

### 4.4 Performance Check (30 min)
- [ ] Landing page loads < 1s
- [ ] Recipe preview renders < 2s
- [ ] Site generation < 3s (without LLM)
- [ ] Published site loads < 500ms
- [ ] Total page weight: HTML + CSS + JS < 200kb (excluding CDN)

---

## Phase 5: Deployment

### 5.1 Pre-Deploy (1 hour)
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm run build:css` (generate production uno.css)
- [ ] `composer test` — all pass
- [ ] `npm test` — all pass
- [ ] `composer lint` — no errors
- [ ] `npm run lint` — no errors
- [ ] Commit all changes

### 5.2 Fly.io Setup (1 hour)
- [ ] `flyctl auth login`
- [ ] `flyctl apps create valoric` (or use existing)
- [ ] `flyctl volumes create valoric_data --size 1 --region iad`
- [ ] `flyctl secrets set` for all required env vars
- [ ] `flyctl deploy`
- [ ] `flyctl status` — verify running

### 5.3 DNS & Domain (30 min)
- [ ] Add A record at registrar
- [ ] Add CNAME wildcard
- [ ] `flyctl domains add valoric.io`
- [ ] `flyctl domains add *.valoric.io`
- [ ] Wait for SSL provisioning (5-30 min)
- [ ] Verify HTTPS works

### 5.4 Stripe Live Config (30 min)
- [ ] Create Stripe products + prices (Starter $9, Pro $29, Agency $79)
- [ ] Copy price IDs to Fly.io secrets
- [ ] Set up webhook endpoint in Stripe Dashboard
- [ ] Copy webhook secret to Fly.io secrets
- [ ] Redeploy with new secrets
- [ ] Test: subscribe with test card → webhook fires → tier updated

### 5.5 Post-Deploy Verification (30 min)
- [ ] Visit https://valoric.io — landing loads
- [ ] Test recipe preview (no auth)
- [ ] Register account
- [ ] Generate + Save + Publish
- [ ] Visit live site at https://{slug}.valoric.io
- [ ] Unpublish → verify 404
- [ ] `flyctl logs` — no errors

---

## Phase 6: Pre-Launch (1 hour)

- [ ] Landing page: clear value prop + CTA
- [ ] Pricing page: all tiers + Stripe buttons work
- [ ] Recipe thumbnails render
- [ ] Published sites load < 2s
- [ ] HTTPS everywhere
- [ ] No console errors
- [ ] Mobile-responsive on all views
- [ ] Cookie consent works
- [ ] Error states tested
- [ ] Database backup strategy (Fly.io volume snapshots)

---

## Total Estimate

| Phase | Hours |
|-------|-------|
| 1. Backend | 11 |
| 2. Alpine | 8 |
| 3. CSS/Visual | 7 |
| 4. Integration | 2.5 |
| 5. Deployment | 3.5 |
| 6. Pre-launch | 1 |
| **Total** | **33 hours** |

~5 days at 7 hours/day. Can parallelize: Phase 1 + Phase 2 are independent.

---

## Implementation Order (Session-Ready)

### Session A: Backend Core (4-5 hours)
1. Database: add stripe_events table
2. Create Site.php with publish/unpublish/update logic
3. Add API handlers to api.php
4. Router update for subdomain serving
5. Test: publish a project, visit subdomain

### Session B: Alpine Integration (3-4 hours)
1. Add Alpine.js to index.php
2. Create global valoric component
3. Migrate modals to Alpine
4. Migrate toast to Alpine
5. Add loading states

### Session C: Frontend Polish (3-4 hours)
1. Publish UI in editor
2. Sites management view
3. Recipe thumbnails
4. Empty states + skeletons
5. Responsive testing

### Session D: Deploy + Go Live (2-3 hours)
1. Build CSS, run tests
2. Fly.io deploy
3. DNS + SSL
4. Stripe live config
5. End-to-end verification
