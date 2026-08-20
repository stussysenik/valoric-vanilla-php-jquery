# Proposal: Valoric Sellable MVP

> Status: **Draft** · Priority: P0 · Blocked by: none

---

## Problem

Small businesses and solo operators need a professional web presence but face a gap between DIY builders (too generic, too much work) and agencies ($3k-$10k, weeks of timeline). Existing AI site builders produce opaque, uneditable output. No tool offers a **deterministic, inspectable, recipe-first generation loop** with instant visual feedback and a clear path to a live site.

## Proposal

Ship a sellable MVP of Valoric that takes a user from **zero to a live, hosted website in under 60 seconds** — with full visual editing, recipe-based starting points, optional AI refinement, and Stripe-powered subscriptions for hosting and limits.

## Goals

1. **Functional core loop**: Landing → Recipe select → Business input → Live preview → Publish to URL
2. **Monetizable**: Stripe subscriptions with tiered limits (Starter/Pro/Agency)
3. **Deployed**: Running on a real domain with HTTPS, persistent storage, and site hosting
4. **Professional output**: Generated sites look credible at all viewports
5. **Agent-native**: The same structured grammar is operable via autonomous agents

## Non-Goals

- Multi-page sites (v1 is one-page per recipe)
- Marketplace or template marketplace
- Real-time collaboration
- Mobile app
- Arbitrary CSS editing
- Internationalization

## Success Criteria

- A stranger can land on Valoric, generate a site, and publish it to a live URL — without reading docs
- A paying subscriber (Pro $29/mo) can manage up to 25 sites with a custom domain
- The system is deployed, monitored, and billing works end-to-end
- The deterministic renderer produces the same output for the same input (tested)
