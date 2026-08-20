## Why

We have 8+ repos implementing the same product across different stacks:
- `valoric` (Haxe/Rust) — the vision repo, canvas-based, most complete design system
- `valoric-vanilla-php-jquery` (PHP) — the "levelsio stack," most shippable
- `valoric-typescript` (TS/React/Tauri) — the "one product home" per CLAUDE.md
- `valoric-svelte`, `valoric-vue-js`, `valoric-next-js` — more stack proofs
- `valoric-zig`, `valoric-deno-fresh` — experiments
- `SPEC_VALORIC_B2B.md` (Elixir/OTP) — a completely different product (agent runtime)

This is unsustainable. Every feature gets implemented 3-4 times (or zero times because nobody knows which repo is the real one). The PHP builder has billing. The Haxe repo has the design system. The TS repo has the WASM kernel. Nothing is whole.

We need a unified strategy: one product, one primary repo, clear roles for the others.

## What Changes

- **Primary repo**: One repo becomes THE product. Others become satellites with clear purposes.
- **Stack decision**: Commit to one stack for shipping. No more "let's also build it in Svelte."
- **Feature parity map**: Every feature is implemented in the primary repo first. Others import/subscribe.
- **Kill or park**: Experiments that haven't shipped in 30 days get archived.

## Capabilities

### New Capabilities
- `product-strategy`: Single source of truth for what Valoric is and which stack ships it

### Modified Capabilities
- `all-repos`: Each repo gets a clear role (primary, proof-bench, experiment, archive)

## Impact

- **Affected repos**: All 8+ repos get reclassified
- **New dependencies**: None
- **APIs**: None directly (strategy change only)
- **Systems**: Repo organization, CI/CD, documentation
- **Breaking**: No code breaking changes. Focus and prioritization changes only.
