## 1. Repo Structure & Tooling

- [ ] 1.1 Create `composer.json` with PHPUnit + PHP_CodeSniffer dependencies
- [ ] 1.2 Create `package.json` with ESLint + Prettier dev dependencies
- [ ] 1.3 Create `phpcs.xml` config (PSR-12 standard, target `src/` and `public/`)
- [ ] 1.4 Create `.eslintrc.json` config (airbnb-base, browser env)
- [ ] 1.5 Create `.prettierrc` config
- [ ] 1.6 Create `tests/` directory with PHPUnit config
- [ ] 1.7 Create pre-commit shell hook script
- [ ] 1.8 Create `.gitignore` (vendor/, node_modules/, *.sqlite, .env)

## 2. Layout Engine (Core)

- [ ] 2.1 Refactor `LayoutEngine` class: palette resolution, tone spacing mapping, grid class generation
- [ ] 2.2 Refactor `SiteGenerator` to use LayoutEngine for all presentation classes
- [ ] 2.3 Add responsive breakpoint helpers (mobile/tablet/desktop grid classes)
- [ ] 2.4 Ensure all 10 section types render with correct grid + spacing
- [ ] 2.5 Add XSS escaping verification to all render paths
- [ ] 2.6 Ensure deterministic output (no randomness in any render path)

## 3. Grammar System

- [ ] 3.1 Expand `grammar.json` lexicon with all required fields and constraints
- [ ] 3.2 Add pattern validation for email/phone fields
- [ ] 3.3 Add all 5 archetype default profiles
- [ ] 3.4 Add all 5 palette definitions
- [ ] 3.5 Add all 4 tone definitions with spacing + typography

## 4. Testing

- [ ] 4.1 Write GrammarTest: validate, applyDefaults, archetype lookup
- [ ] 4.2 Write GeneratorTest: render all palettes, all sections, determinism
- [ ] 4.3 Write LayoutEngineTest: grid classes, spacing tokens, escaping
- [ ] 4.4 Write ApiTest: generate, render, error handling
- [ ] 4.5 Verify `composer test` exits 0 with all tests passing

## 5. Linting

- [ ] 5.1 Run `composer lint-fix` on all PHP files
- [ ] 5.2 Run `npm run lint-fix` on all JS files
- [ ] 5.3 Run `npm run format` on CSS/JS
- [ ] 5.4 Verify all lint commands pass clean

## 6. Persistence & Auth

- [ ] 6.1 Create `src/Database.php`: PDO SQLite connection, schema init
- [ ] 6.2 Create `src/Auth.php`: register, login, logout, session management
- [ ] 6.3 Create `src/Project.php`: CRUD for user projects with tier limits
- [ ] 6.4 Add users table schema (email, password_hash, tier, created_at)
- [ ] 6.5 Add projects table schema (user_id, name, params_json, html, created_at, updated_at)
- [ ] 6.6 Create `public/api.php` auth endpoints: register, login, logout, me

## 7. Studio UI & Navigation

- [ ] 7.1 Create `src/Router.php`: hash-based SPA routing
- [ ] 7.2 Create `public/views/dashboard.php`: site list, empty state, new site CTA
- [ ] 7.3 Create `public/views/projects.php`: searchable project list with delete
- [ ] 7.4 Create `public/views/editor.php`: existing generator UI (moved from index.php)
- [ ] 7.5 Create `public/views/settings.php`: API key, provider, subscription display
- [ ] 7.6 Create `public/views/auth.php`: login + register forms
- [ ] 7.7 Create `public/views/nav.php`: persistent navigation bar
- [ ] 7.8 Refactor `app.js` to support view routing and auth state
- [ ] 7.9 Style all views with Tachyons + custom CSS

## 8. Billing

- [ ] 8.1 Create `vendor/` Stripe SDK via composer
- [ ] 8.2 Create `src/Billing.php`: createCheckoutSession, handleWebhook, getTier
- [ ] 8.3 Create `public/api.php` billing endpoints: subscribe, webhook, status
- [ ] 8.4 Add tier check to project creation flow
- [ ] 8.5 Add `public/views/pricing.php`: tier comparison table

## 9. Integration & Polish

- [ ] 9.1 Wire all views together with working navigation
- [ ] 9.2 Add auth middleware to protected endpoints
- [ ] 9.3 Add tier enforcement to project save/create
- [ ] 9.4 Final lint pass on all files
- [ ] 9.5 Final test pass — all green
- [ ] 9.6 Update `run.sh` to support production mode
- [ ] 9.7 Create `.env.example` with all required variables
- [ ] 9.8 Final visual QA: generate a site end-to-end
