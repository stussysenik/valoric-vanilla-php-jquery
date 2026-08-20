# Valoric Positioning

This change defines what Valoric sells, to whom, and why — so every future spec, feature decision, and line of marketing copy has a single source of truth.

## Read order

1. [proposal.md](proposal.md) — What we sell, who pays, why they pay
2. [design.md](design.md) — Customer segments, jobs to be done, positioning constraints
3. [specs/product-positioning/spec.md](specs/product-positioning/spec.md) — Observable requirements for messaging, UX, and taste

## The one-liner

**"Valoric generates production-ready websites from a sentence — deterministic, portable, and yours to host anywhere."**

## What we sell

A deterministic website factory. The output is production-ready HTML. The operator is a freelancer or agency. The value is speed + quality + ownership.

## Who pays

| Segment | Share | What they pay for |
|---|---|---|
| Freelance web generalist | ~60% | Speed — go from client meeting to credible site in one session |
| Small agency | ~25% | Consistency — repeatable process across junior designers |
| Developer who hates design | ~15% | Convenience — get a landing page without spending a weekend |

## Why this matters for specs

Every future spec decision is tested against positioning:

- Does this improve the HTML artifact? (OUTPUT_IS_THE_PRODUCT)
- Is generation under 60 seconds? (SPEED_IS_A_FEATURE)
- Is export at least as good as publish? (PORTABLE_OVER_HOSTED)
- Is the core path deterministic? (DETERMINISTIC_OVER_RANDOM)
- Do we assume design vocabulary or hide it? (CODE_AWARE_OVER_NOCODE)
