# Product Unification Strategy Spec

## ADDED Requirements

### Primary Repo

**Requirement:** `valoric-vanilla-php-jquery` SHALL be the primary product repo for the next 90 days.

*GIVEN* any new feature request
*WHEN* prioritizing work
*THEN* the feature SHALL be implemented in `valoric-vanilla-php-jquery` first
*AND* other repos SHALL NOT receive new customer-facing features during this period

### Repo Roles

**Requirement:** Each repo SHALL have exactly one role classification.

*GIVEN* the repo landscape
*WHEN* classifying repos
*THEN*:
- `valoric-vanilla-php-jquery` = PRIMARY (ships to customers)
- `valoric` (Haxe) = R&D (future tech, no customer pressure)
- `valoric-typescript` = PROOF BENCH (kernel/WASM experiments)
- `valoric-svelte`, `valoric-vue-js`, `valoric-next-js` = PARKED (archived, no work)
- `valoric-zig`, `valoric-deno-fresh` = ARCHIVE (read-only)
- `SPEC_VALORIC_B2B.md` = FUTURE PRODUCT (separate, after revenue)

**Requirement:** PARKED and ARCHIVE repos SHALL receive no commits during the 90-day focus period.

*GIVEN* a parked or archive repo
*WHEN* a developer wants to add a feature
*THEN* the feature SHALL be redirected to the primary repo
*AND* the only exception is security fixes (not applicable for experiments)

### Revenue-First Decision Making

**Requirement:** Every technical decision SHALL be evaluated against time-to-revenue.

*GIVEN* a technical choice (e.g., "should we rebuild the renderer in Haxe?")
*WHEN* making the decision
*THEN* the default answer SHALL be "implement in PHP first, prove revenue, then rebuild if needed"
*AND* the only exception is when a feature is technically impossible in PHP

**Requirement:** The PHP builder SHALL reach 10 paying customers before any non-PHP repo receives new features.

*GIVEN* the milestone of 10 paying customers
*WHEN* reached
*THEN* the team MAY propose a stack migration or new repo work
*AND* the decision SHALL be based on evidence (revenue data, customer feedback, technical constraints)

### Commitment to Shipping

**Requirement:** Each OpenSpec SHALL be implemented and shipped within one week.

*GIVEN* an approved OpenSpec (generation quality, shippable MVP, WebContainer runtime)
*WHEN* implementation begins
*THEN* it SHALL be committed, tested, and deployed within 7 days
*AND* scope SHALL be cut to meet this deadline (not extended)

**Requirement:** Shipping SHALL be defined as "available on the production instance for real users."

*GIVEN* a completed OpenSpec
*WHEN* tasks are done
*THEN* the feature SHALL be live at the production URL
*AND* not just committed or merged
