## Why

Valoric is a B2B web builder that turns a business description into a complete, professional website. The current codebase has a working prompt→params→HTML pipeline but lacks the hardening, testing, navigation, and monetization layer needed to charge for it. We need to ship a weekend kernel that's lint-clean, fully tested, has full studio navigation, and a Stripe billing hook — the smallest slice that a business would pay for.

## What Changes

- **Layout Engine v2**: Deterministic renderer with grid system, responsive breakpoints, spacing tokens, section composition. Same params = same HTML. Zero randomness.
- **Grammar Hardening**: Expanded lexicon with validation, type safety, default application per archetype.
- **Test Suite**: PHPUnit tests for Grammar, Generator, LayoutEngine. 100% coverage on core render paths.
- **Linting Pipeline**: PHP_CodeSniffer (PSR-12), ESLint (airbnb-base), Prettier. Husky-style pre-commit via shell hook.
- **Studio Navigation**: Full SPA routing — Dashboard, Projects, Editor (existing), Settings, Auth views.
- **Persistence Layer**: SQLite for users, projects, sites. Session-based auth.
- **Billing Hook**: Stripe Checkout integration for subscription tiers (Starter/Pro/Agency).
- **Deployment**: One-click publish to subdomain or export static HTML.

## Capabilities

### New Capabilities
- `layout-engine`: Deterministic grid-based layout renderer with responsive breakpoints and spacing tokens
- `grammar-system`: Validated parameter lexicon with archetype defaults and type enforcement
- `studio-navigation`: Full SPA routing between dashboard, projects, editor, settings, auth
- `persistence`: SQLite-backed user/project/site storage with session auth
- `billing`: Stripe subscription integration with tiered access control
- `testing`: PHPUnit test suite covering all core render and validation paths
- `linting`: PHP_CodeSniffer + ESLint + Prettier with pre-commit enforcement

### Modified Capabilities
- None (greenfield kernel build-out)

## Impact

- **Affected code**: All files under `src/`, `public/`, new `tests/`, new `config/`
- **New dependencies**: `composer` (phpunit, squizlabs/php_codesniffer), `npm` (eslint, prettier)
- **APIs**: Existing `api.php` extended with auth, project, billing endpoints
- **Systems**: SQLite database file, Stripe webhook endpoint
- **Breaking**: None — existing API contract preserved, new endpoints additive
