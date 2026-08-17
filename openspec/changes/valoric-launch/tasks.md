# Implementation Tasks

## Slice 1 — Recipe kernel

- [ ] Add immutable recipe catalog with three starter recipes.
- [ ] Add document validator and fixture tests.
- [ ] Render recipe documents through the existing layout engine.
- [ ] Add catalog and preview UI with responsive states.
- [ ] Establish the single `public/assets/app.js` shell with named pure sections.
- [ ] Add UnoCSS CLI/config with `presetWind3`, Tachyons-compatible shortcuts, and committed output.

## Slice 2 — Module remix

- [ ] Define module contracts for hero, proof-strip, feature-grid, testimonial, pricing, FAQ, CTA, and footer.
- [ ] Add patch apply/revert behavior.
- [ ] Add module focus, edit, remix, replace, and undo interactions.
- [ ] Add deterministic seeded variants and visual review fixtures.

## Slice 3 — AI copilot

- [ ] Add prompt-to-patch contract with strict JSON validation.
- [ ] Reject unknown module ids, fields, variants, oversized text, and invalid themes.
- [ ] Preview patches before apply; preserve undo.
- [ ] Add local deterministic fallback and provider error states.

## Slice 4 — Workspace and auth

- [ ] Add registration, login, logout, session expiry, CSRF tokens, and password reset path.
- [ ] Add workspace/project ownership and authorization tests.
- [ ] Add project autosave/manual save, reopen, revision metadata, and delete confirmation.
- [ ] Add HTML export with safe headers and a downloadable filename.

## Slice 5 — Paid entitlements

- [ ] Configure plan catalog and capability matrix.
- [ ] Create Stripe Products/Prices per plan in test mode.
- [ ] Implement Checkout and Customer Portal using server-side StripeClient.
- [ ] Verify and idempotently process subscription webhooks.
- [ ] Enforce limits in the domain service and expose upgrade states in UI.
- [ ] Decide and configure Stripe Tax/registrations before charging real customers.

## Slice 6 — Publish

- [ ] Add publication snapshot and immutable render record.
- [ ] Add public publication route with no authenticated data leakage.
- [ ] Add publish/unpublish status and plan entitlement check.
- [ ] Add robots/security headers and asset loading policy.

## Slice 7 — Launch gate

- [ ] Add production configuration validation and secret redaction.
- [ ] Add migrations/backups/restore drill for SQLite.
- [ ] Add rate limiting for auth, generation, AI, and webhook endpoints.
- [ ] Add structured error logs and request correlation ids.
- [ ] Run PHP/JS lint, PHPUnit, smoke test, accessibility pass, and two-width visual review.
- [ ] Deploy to staging, run test-mode checkout, then deploy production.

## Enterprise hardening extension

- [ ] Add organization/workspace membership, invitations, roles, and seat limits.
- [ ] Add append-only audit events for auth, project, publication, entitlement, and admin actions.
- [ ] Add data export and account deletion workflow with retention policy.
- [ ] Add configurable session policy, password reset, optional MFA/passkey integration seam, and admin offboarding.
- [ ] Add SSO/SAML/SCIM as a post-launch capability with a provider-neutral boundary.
- [ ] Add incident runbook, support contact path, status communication, and recovery objectives.

## Commit plan

One reversible commit per slice. Do not combine billing and visual polish. Deploy only after Slice 7 is green.
