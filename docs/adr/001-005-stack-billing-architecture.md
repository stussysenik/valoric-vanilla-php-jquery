# Architecture Decision Records

## ADR-001: PHP/jQuery as Primary Stack (levelsio stack)

**Status:** Accepted  
**Date:** 2026-08-18

### Context

Valoric exists across 8+ repos in different stacks (Haxe, TypeScript, Svelte, Vue, Zig, Deno, Nim, Clojure, PHP). Each explored a different angle but none has revenue. We need to converge on one stack for shipping.

### Decision

Use vanilla PHP + jQuery as the primary product stack for the next 90 days. All customer-facing features ship here first.

### Rationale

- **Ships fastest.** No build step, no WASM compilation, no canvas engine. Edit code, refresh browser.
- **Already works.** Auth, billing, projects, tests — all implemented. Not a greenfield.
- **levelsio philosophy.** Ship fast, iterate in public, revenue first. The "uncool" stack that pays rent.
- **Revenue funds vision.** The Haxe/TS work (IR, canvas, agents) continues as R&D. PHP revenue buys runway.
- **Proven model.** Basecamp, Stripe's early days, Laravel Spark — PHP ships products.

### Consequences

- Technical debt in PHP is accepted. Refactor after revenue, not before.
- Haxe work continues but without customer pressure. It's R&D.
- Other stacks (Svelte, Vue, Zig, Deno) are parked until PHP proves PMF.
- If PHP proves incapable of a needed feature (proven, not assumed), we revisit.

### Reversibility

Fully reversible. If PHP hits a wall, we migrate to TypeScript with all the learnings. The grammar.json, design tokens, and API contract are stack-agnostic.

---

## ADR-002: Credits Over Subscriptions (for MVP)

**Status:** Accepted  
**Date:** 2026-08-18

### Context

The current billing uses Stripe Checkout with subscription tiers (Starter/Pro/Agency). This is complex to implement correctly and creates decision paralysis for customers ("which tier do I need?").

### Decision

Use a simple credit system for MVP. $1 = 10 credits. 1 generation = 1 credit. No tiers, no monthly fees. Free tier: 2 generations without payment.

### Rationale

- **Simplicity.** One price, one action. Buy credits, spend credits.
- **No commitment.** Customer pays $5, gets 50 generations. No "cancel my subscription" friction.
- **levelsio-style.** One product, one price. No pricing page with 4 tiers and a "most popular" badge.
- **Data first.** After 100 customers, we know usage patterns. THEN design subscriptions based on evidence.

### Consequences

- Lower revenue per customer initially (no monthly recurring).
- Simpler implementation (no proration, no tier upgrades/downgrades).
- May need to add subscriptions later for predictable revenue.
- Stripe fees are higher per transaction (2.9% + $0.30), so minimum purchase is $5.

### Reversibility

Credits and subscriptions can coexist. We can add a "Pro plan: 200 credits/month for $15" later without removing pay-as-you-go.

---

## ADR-003: Valoric-Provisioned LLM (Not BYOK)

**Status:** Accepted  
**Date:** 2026-08-18

### Context

Current product requires users to bring their own OpenAI API key. This creates massive onboarding friction — 90% of target users (small business owners) don't have an API key and won't go get one.

### Decision

Valoric holds a server-side OpenAI key. Users pay Valoric via credits. BYOK becomes an optional power-user feature in Settings, not the default.

### Rationale

- **Removes #1 friction.** User doesn't need to understand API keys, billing, rate limits.
- **Margin.** Valoric marks up credits 2-3x over OpenAI cost. This is the business model.
- **Privacy.** API key stored in .env, never logged, rate-limited per user.
- **BYOK stays.** Power users (agencies with their own keys) can still use theirs and skip credits.

### Consequences

- Valoric pays OpenAI, bears cost risk if users generate heavily.
- Need to monitor costs and adjust credit pricing if OpenAI changes rates.
- Server-side key must be secured (env var, never in code, never logged).

### Reversibility

BYOK still exists in settings. If Valoric-provisioned LLM becomes unprofitable, we can shift to BYOK-only.

---

## ADR-004: WebContainer for Preview (Not Generation)

**Status:** Accepted  
**Date:** 2026-08-18

### Context

The vision (from SPEC_VALORIC_B2B.md) is an agentic runtime where creations are live, not static. WebContainers (from StackBlitz) run Node.js in-browser via wasm. We want to integrate this.

### Decision

WebContainers are used for preview only. PHP still generates the files. WebContainer serves them as live, interactive previews in the browser. If WebContainer fails, fall back to static iframe preview.

### Rationale

- **Separation of concerns.** Generation = server-side (PHP Grammar + LayoutEngine). Preview = client-side (WebContainer).
- **Graceful degradation.** Preview must always work. WebContainer is an enhancement, not a requirement.
- **No server cost for preview.** Runs entirely in user's browser.
- **Future path.** When we have the IR compiler in Haxe/TS, generation can also move client-side. For now: PHP generates, WebContainer previews.

### Consequences

- WebContainer API requires auth (client ID). If auth expires, preview falls back to static.
- Adds ~100KB to page load (WebContainer API script).
- Preview load time target: <5 seconds.

### Reversibility

WebContainer is additive. Removing it = back to iframe preview. Zero risk.

---

## ADR-005: Determinism as Non-Negotiable

**Status:** Accepted  
**Date:** 2026-08-18

### Context

The Haxe repo's VALORIC.mdx states: "Same params = same HTML. Zero randomness." This is a core property that enables testing, agent operations, and billing integrity. The PHP builder must maintain this.

### Decision

All generation paths SHALL be deterministic. Same input (params) → same output (HTML), every time. This includes content, images, fonts, and visual variants.

### Rationale

- **Testing.** Deterministic output means tests are reliable. No flaky tests.
- **Billing.** "You cannot be billed for a failure." If generation is deterministic, we can verify it worked before charging.
- **Agent operations.** The refine endpoint edits params and re-renders. Determinism means the agent can predict the result of its edits.
- **Debugging.** When something breaks, we can reproduce it exactly.

### Consequences

- No random variation in output (even for "variety").
- Visual variants are selected by hash of params, not randomly.
- Image URLs are keyword-derived, not randomly selected.
- Content templates are deterministic given the same input.

### Reversibility

This is a property, not a feature. It's enforced by tests, not by code structure. If we need randomness later (e.g., "surprise me" feature), we add a `seed` param that makes it deterministic per-seed.
