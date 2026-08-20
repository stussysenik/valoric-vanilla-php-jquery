# ADR: Sellable MVP Architecture Decisions

> Status: **Draft** · Date: 2026-01-18

---

## ADR-001: Alpine.js alongside jQuery

**Status**: Proposed

**Context**: The app is built as a jQuery SPA with hash-based routing. Adding reactive UI patterns (modals, toasts, loading states) in jQuery requires verbose DOM manipulation. Alpine.js provides declarative reactivity with minimal footprint.

**Decision**: Load Alpine.js alongside jQuery (not replacing it). jQuery owns routing, AJAX, and iframe rendering. Alpine owns component-level UI state (modals, toasts, transitions).

**Consequences**:
- (+) Small bundle (~15kb gzipped, no build step)
- (+) Declarative UI state is more maintainable
- (+) No conflict — different responsibilities
- (−) Two libraries to reason about
- (−) Must maintain clear separation of concerns

## ADR-002: Same-app Site Hosting

**Status**: Proposed

**Context**: Published sites need to be served at `*.valoric.io`. Options: (A) same PHP app with router update, (B) separate static hosting (S3/CloudFront).

**Decision**: Option A for MVP. The PHP router detects subdomain, serves pre-rendered HTML from `public/sites/{slug}/`. No CDN, no edge caching initially.

**Consequences**:
- (+) Zero additional infrastructure
- (+) Same SSL certificate (Fly.io managed)
- (+) Instant publish (just write a file)
- (−) Limited scale (single VM)
- (−) No edge caching
- → Migrate to S3/CloudFront if traffic demands

## ADR-003: SQLite for Sites + Events

**Status**: Proposed

**Context**: Sites and Stripe events need persistence. Options: extend existing SQLite, or add PostgreSQL.

**Decision**: Extend SQLite. The scale of a single-tenant SaaS (hundreds to low thousands of sites) is well within SQLite's capabilities. Fly.io volumes provide persistence.

**Consequences**:
- (+) No new infrastructure
- (+) Single file backup
- (+) Already the established pattern
- (−) Write concurrency limited (acceptable for MVP)
- → Migrate to PostgreSQL if multi-instance scaling needed

## ADR-004: UnoCSS + Tachyons Coexistence

**Status**: Proposed

**Context**: Tachyons provides layout/spacing utilities. UnoCSS provides custom theme tokens and attributify mode. Both are atomic CSS but serve different purposes.

**Decision**: Tachyons from CDN for layout + UnoCSS compiled locally for custom tokens. UnoCSS `presetUno()` is NOT imported (would duplicate Tachyons). Only custom theme + attributify.

**Consequences**:
- (+) Tachyons covers 80% of utility needs
- (+) UnoCSS fills the gaps (custom colors, shadows, etc.)
- (+) Attributify mode for cleaner HTML in places
- (−) Two CSS sources to manage
- (−) Must discipline: no duplicate utilities

## ADR-005: Stripe Subscriptions (not Credits)

**Status**: Proposed

**Context**: The glossary mentions a credit-based model ($1 = 10 credits, 1 site = 1 credit). The codebase has tier-based limits (Starter/Pro/Agency).

**Decision**: Tier-based subscriptions. Simpler to understand, simpler to implement, and aligns with existing `users.tier` column and `Project::TIER_LIMITS` constant. Credits can be a future add-on.

**Consequences**:
- (+) Clear upgrade path
- (+) Existing code already supports tiers
- (+) Stripe Subscriptions handles recurring billing
- (−) Less granular than credits
- → Credits can be added as a second payment dimension later

## ADR-006: Slug-based Site URLs

**Status**: Proposed

**Context**: Sites need a URL pattern. Options: `valoric.io/s/{slug}`, `{slug}.valoric.io`, `valoric.io/view/{id}`.

**Decision**: Subdomain: `{slug}.valoric.io`. Cleaner, more professional, easier to map custom domains to.

**Consequences**:
- (+) Professional appearance (your site at its own subdomain)
- (+) Easy custom domain mapping (CNAME → {slug}.valoric.io)
- (+) Fly.io wildcard SSL covers all subdomains
- (−) Requires wildcard DNS
- (−) Slightly more complex router
