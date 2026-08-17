# Proposal: Valoric Launch

## Problem

Small businesses and agencies need credible one-page sites quickly, but a blank canvas is slow and generic AI output is difficult to control. Valoric needs to turn its existing deterministic PHP renderer into a product with taste, repeatability, ownership, and a path to payment.

## Vision

Valoric is a playful B2B recipe studio. Customers browse curated one-page compositions, inspect reusable modules, fork a recipe into a project, and iterate through direct edits or AI-suggested structured patches. The system produces production-usable HTML without asking users to understand code.

The reference model is a curated gallery plus section-level exploration, adapted into an executable workbench: inspiration becomes a working site instead of a screenshot. One Page Love’s current product emphasizes curated one-pagers, templates, screenshots, live demos, and page sections; Valoric uses those interaction ideas without copying its content or brand.

## Business model

- Starter: limited active projects and recipe remixes.
- Pro: more projects, exports, and AI remixes.
- Agency: high project limits, publishing, and client-ready handoff.

Exact prices and tax treatment are configuration, not renderer logic. Stripe Billing and Checkout handle recurring payment; Stripe Customer Portal handles self-service changes.

## Goals

- Onboard a user and produce a credible preview in one session.
- Make recipe/module structure durable and extensible.
- Keep AI constrained to validated data patches.
- Store projects with ownership and recoverable history.
- Accept recurring payments and synchronize entitlements from webhooks.
- Export or publish a usable responsive site.
- Deploy safely with secrets, migrations, backups, logs, and rollback.

## Non-goals

Realtime collaboration, arbitrary code execution, a marketplace, custom domains in the first launch, a React rewrite, multi-page CMS, white-label billing, and usage-based AI billing. Track these as later proposals.

## Success criteria

- A new user can choose a recipe, preview it, and understand the next action without instruction.
- The same recipe data produces byte-identical HTML across repeated renders.
- A project survives refresh, logout/login, and export.
- A paid checkout changes entitlements only after verified webhook processing.
- A published site is usable at mobile and desktop widths.
- A fresh deployment can be verified with a smoke checklist and rolled back without data loss.
