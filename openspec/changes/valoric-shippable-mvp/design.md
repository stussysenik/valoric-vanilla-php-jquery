## Context

Current onboarding: register → enter API key → generate. This is a leaky funnel. 90% of target users (small business owners) don't have an API key and won't go get one. The 10% who do have one will use it for 1 generation and churn.

**Constraints:**
- Must work without user-provided API key (Valoric provisions LLM)
- Must be simple enough for a non-technical user (credit card → site → done)
- Must have a free tier (levelsio rule: let people try before they buy)
- Must not require complex subscription management (start with credits, add subscriptions later)
- Must be deployable on a single server (no microservices, no queue workers)

**Stakeholders:**
- Small business owners (non-technical, want a site, willing to pay $10-50)
- Solo agencies (technical, want BYOK option, want bulk pricing)

## Goals / Non-Goals

**Goals:**
- User can go from landing page to generated site in under 60 seconds
- User can pay with credit card without leaving the app
- User can export a usable .zip file
- Free tier exists (2 generations) to remove signup friction
- BYOK is optional power-user feature, not default

**Non-Goals:**
- Complex subscription tiers (Starter/Pro/Agency) — too early
- Team/multi-seat accounts
- Custom domains
- White-label
- Usage analytics dashboard

## Decisions

### 1. Credits over subscriptions (for now)
**Decision:** Simple credit system. $1 buys 10 credits. 1 generation = 1 credit. No monthly fees, no tiers, no commitment.

**Rationale:** Simpler to implement. Simpler to understand. No "which tier do I need?" decision paralysis. levelsio-style: one price, one product.

**Alternative rejected:** Subscription tiers — too complex for MVP, hard to price correctly before we know usage patterns.

### 2. Stripe PaymentIntent (not Checkout)
**Decision:** Use Stripe PaymentIntent with Stripe.js for in-app card input. User never leaves Valoric to pay.

**Rationale:** Better UX than redirecting to Stripe Checkout. Feels native. Higher conversion.

**Alternative rejected:** Stripe Checkout redirect — adds friction, feels like leaving the product.

### 3. Valoric-provisioned LLM (server-side key)
**Decision:** Valoric holds a server-side OpenAI key. User credits pay for LLM usage. BYOK is optional override in settings.

**Rationale:** Removes the #1 onboarding friction. User doesn't need to understand API keys. Valoric marks up credits 2-3x over OpenAI cost = margin.

**Alternative rejected:** Continue BYOK-only — kills conversion for non-technical users.

### 4. Free tier: 2 generations
**Decision:** No credit card required for first 2 generations. After that, paywall.

**Rationale:** levelsio rule. Let people see the quality before asking for money. 2 is enough to evaluate, not enough to abuse.

**Alternative rejected:** No free tier — too much friction. Unlimited free — no revenue.

### 5. Export as .zip
**Decision:** Generated HTML + CSS + JS packaged into a .zip download. Self-contained, works offline, can be hosted anywhere.

**Rationale:** User owns the output. No lock-in. Can host on Netlify, Vercel, their own server. This is the deliverable they pay for.

**Alternative rejected:** Hosted sites (too complex for MVP), raw HTML copy-paste (too primitive).

## Risks / Trade-offs

- **[LLM cost volatility]** → Mitigation: credit price adjusts with OpenAI pricing. Buffer 30% margin minimum.
- **[Fraud / free tier abuse]** → Mitigation: email verification required, rate limit per IP, 2 free generations max per email.
- **[Stripe fees eat margin]** → Mitigation: minimum purchase $5 (not $1). Stripe fee is 2.9% + $0.30 — $5 minimum keeps fee under 10%.
- **[Server-side API key exposure]** → Mitigation: key stored in .env, never logged, rate-limited per user.

## Migration Plan

1. Add `credits` column to users table
2. Create `credits-buy` endpoint (Stripe PaymentIntent)
3. Create `credits-balance` endpoint
4. Modify `generate` to check/consume credits
5. Add free tier tracking (generations_used column)
6. Create export endpoint (HTML → .zip)
7. Update frontend: remove API key from onboarding, add "Buy credits" flow
8. BYOK becomes optional in settings

Rollback: Git revert. Additive schema changes only (new columns, new endpoints).
