## Context

Valoric is a B2B web builder: user describes a business, system generates a professional multi-section website. Current codebase has a working LLM→params→HTML pipeline with a basic studio UI. We need to harden it into a chargeable product with auth, persistence, billing, full navigation, and comprehensive tests — all in a weekend.

**Constraints:**
- Vanilla PHP + jQuery (no framework, no build step for the core)
- BYOK LLM (no server-side key storage)
- SQLite for persistence (no external DB dependency)
- Single-server deployable (no containers required)
- Weekend timeline = prioritize the chargeable core, defer nice-to-haves

**Stakeholders:**
- Solo developer / small agency selling site generation as a service
- End users (small business owners who need a web presence)

## Goals / Non-Goals

**Goals:**
- Deterministic, tested layout engine that's visually polished
- Full studio navigation (dashboard → projects → editor → settings)
- Auth + persistence (SQLite, sessions)
- Stripe billing hook (tiers enforce site limits)
- Lint-clean code (PHP PSR-12, JS airbnb-base, Prettier)
- PHPUnit test suite with render/validation coverage

**Non-Goals:**
- Multi-page sites (single-page sections only for v1)
- Custom domains (subdomain hosting only)
- Real-time collaboration
- Mobile app
- Advanced animations or custom CSS editing
- Internationalization

## Decisions

### 1. Layout Engine: Class-based section dispatch
**Decision:** Keep the existing `section{Type}()` method dispatch pattern but add a `LayoutEngine` class that handles spacing, grid, and palette resolution separately from content.

**Rationale:** SRP. Generator handles content, LayoutEngine handles presentation. Easier to test each independently.

**Alternative rejected:** Template files (Twig/Blade) — adds dependency, kills the "just run PHP" simplicity.

### 2. Persistence: SQLite via PDO
**Decision:** Use PDO with SQLite for all storage. Single file, zero config, survives deploys.

**Rationale:** No external service needed. PSR-4 autoloading. Easy to back up (one file).

**Alternative rejected:** MySQL/PostgreSQL — requires external service, kills solo-deploy simplicity.

### 3. Auth: PHP sessions + bcrypt
**Decision:** Native PHP sessions with `password_hash(PASSWORD_BCRYPT)`. Simple token in session.

**Rationale:** Built into PHP. No library needed. Secure enough for B2B SaaS at this scale.

**Alternative rejected:** JWT — adds complexity, no stateless benefit for single-server.

### 4. Frontend routing: Hash-based SPA
**Decision:** Client-side routing via `hashchange` event. No server rewrites needed.

**Rationale:** Works with PHP built-in server. No `.htaccess` or nginx config. Levelsio-approved simplicity.

**Alternative rejected:** React/Vue SPA — kills the vanilla stack, adds build step.

### 5. Billing: Stripe Checkout (not custom forms)
**Decision:** Use Stripe Checkout hosted session + webhook. No card data touches our server.

**Rationale:** PCI compliance handled by Stripe. Minimal code. Webhook for tier sync.

**Alternative rejected:** Custom billing UI — PCI scope nightmare.

### 6. Linting: PHP_CodeSniffer + ESLint + Prettier
**Decision:** Industry-standard linters. Composer/npm scripts. Shell pre-commit hook.

**Rationale:** Enforces quality gates automatically. Catches issues before commit.

### 7. Testing: PHPUnit
**Decision:** PHPUnit for PHP tests. Tests organized by class under `tests/`.

**Rationale:** Standard PHP testing. Composer-installable. CI-friendly.

## Risks / Trade-offs

- **[SQLite write concurrency]** → Mitigation: SQLite handles single-server fine. WAL mode if needed.
- **[Stripe webhook delivery]** → Mitigation: Log all webhooks, idempotent handlers.
- **[XSS via generated content]** → Mitigation: `htmlspecialchars()` on all user input in renderer.
- **[LLM cost / rate limits]** → Mitigation: Fallback deterministic params when no API key provided.
- **[Session fixation]** → Mitigation: `session_regenerate_id()` on login.
- **[Weekend timeline]** → Mitigation: Prioritize render correctness → tests → auth → billing. Ship what's chargeable.

## Migration Plan

1. Phase 1: Layout engine + tests + linting (core chargeable)
2. Phase 2: Auth + persistence (multi-user)
3. Phase 3: Billing (monetization)
4. Phase 4: Studio navigation (polish)

Deploy: `git push` → `composer install` → `php -S` or Apache/Nginx vhost. SQLite auto-inits.

Rollback: Git revert. SQLite migrations are additive (no destructive changes).

## Open Questions

- Stripe webhook secret: env var or config file?
- Subdomain hosting: manual DNS or automated?
- Branding: "Made with Valoric" footer on free tier?
