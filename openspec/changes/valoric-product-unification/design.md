## Context

The user (s3nik) is a solo builder operating with autonomous agent infrastructure. Multiple repos exist because each explored a different angle. But exploration without convergence is just noise. The runway is finite (150k-200k budget). We need to ship.

**The core tension:**
- Haxe repo has the best architecture (IR, ledger, design system) but is not shippable yet
- PHP repo is shippable but has the worst architecture (no IR, no design system, no canvas)
- TypeScript repo is in between (WASM kernel, React) but also not shippable
- B2B spec is a different product entirely (agent runtime vs. web builder)

**The question:** Which repo do we bet on for first revenue?

## Decision

### Primary Repo: `valoric-vanilla-php-jquery` (levelsio stack)

**Decision:** The PHP/jQuery builder is THE product for the next 90 days. All three OpenSpecs above (generation quality, shippable MVP, WebContainer runtime) are implemented here first.

**Rationale:**
1. It already works. Auth, billing, projects, tests — all there.
2. It's the fastest to revenue. No build step, no WASM, no canvas engine needed.
3. "levelsio stack" = the philosophy of ship fast, iterate in public, revenue first.
4. The other repos are more ambitious but none of them can take a credit card today.
5. Revenue from PHP funds the vision work in Haxe/TS later.

### Role of Each Repo

| Repo | Role | What Happens |
|---|---|---|
| **`valoric-vanilla-php-jquery`** | **Primary — ships** | All revenue features, all customer-facing work |
| **`valoric` (Haxe)** | **R&D — future** | Canvas, IR, design system, animation. Proofs that fold into PHP later. No customer-facing pressure. |
| **`valoric-typescript`** | **Proof bench** | WASM kernel, Rust core. When PHP needs a client-side kernel, this is where we prove it. |
| **`valoric-svelte` / `valoric-vue-js` / `valoric-next-js`** | **Parked** | Archived. If PHP proves product-market fit, we may rebuild in one of these. Until then: frozen. |
| **`valoric-zig` / `valoric-deno-fresh`** | **Archive** | Interesting experiments. Not the product. |
| **`SPEC_VALORIC_B2B.md` (Elixir)** | **Future product** | Separate company/product. After PHP builder has revenue. Do not mix. |

### What This Means

1. **All developer attention on PHP builder for 90 days.** No Haxe features. No TS features. Ship the PHP product.
2. **Haxe continues as R&D.** The canvas work, IR compiler, animation system — these are the "next product" tech. They get built without revenue pressure and folded into PHP when ready (or used for a v2 rebuild).
3. **One commit per slice.** Each OpenSpec (generation quality, shippable MVP, WebContainer runtime) ships as one atomic, reversible commit.
4. **Revenue target:** First paying customer within 30 days of shipping the MVP spec. 10 paying customers within 60 days.
5. **If PHP builder gets to 100 paying customers:** Rebuild in TypeScript/Haxe with the learnings. The PHP version was always the "levelsio prototype."

## Risks / Trade-offs

- **[PHP is "uncool"]** → Mitigation: Revenue is cool. A paying PHP product beats a free Haxe demo.
- **[Haxe work stalls]** → Mitigation: Haxe is R&D. It's supposed to be slow. PHP revenue funds it.
- **[Technical debt in PHP]** → Mitigation: Accept it. Debt in a shipping product is better than clean code nobody uses. Refactor after revenue.
- **[Miss the "real" product]** → Mitigation: The PHP builder IS the product right now. The vision (IR, canvas, agents) is the product later. Both are real. Sequential, not simultaneous.

## Migration Plan

1. **This week:** Implement `valoric-generation-quality` OpenSpec
2. **Next week:** Implement `valoric-shippable-mvp` OpenSpec
3. **Week 3:** Implement `valoric-webcontainer-runtime` OpenSpec
4. **Week 4:** Onboard first 10 users manually. Get feedback. Iterate.
5. **Day 90:** Evaluate. If revenue, continue PHP. If no revenue, pivot based on learnings.

## The Rule

**No new repos. No new stacks. No new experiments until the PHP builder has 10 paying customers.**

When someone says "let me try this in Rust/Svelte/Flutter/Zig," the answer is: "After 10 paying customers."

The only exception: if a feature CANNOT be implemented in PHP (e.g., WebContainer integration proves to need a different stack), we revisit. But everything in the three OpenSpecs above is implementable in PHP + jQuery.
