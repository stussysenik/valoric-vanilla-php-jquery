# Proposal: Valoric Ship — Grilled B2B Launch Specs

## Problem

The existing `valoric-launch` specs describe the product at a high level but leave critical implementation decisions ambiguous. Types are loosely defined, edge cases are unaddressed, and contract boundaries are fuzzy. This means implementation requires constant re-litigation of decisions that should be settled before code is written.

## Vision

A set of implementation-ready specs where every type, contract, validation rule, error case, and behavioral boundary is explicitly stated. An implementer should be able to read a spec and write code without making a single product decision.

## Approach

For each domain, we specify:

1. **Type contracts** — exact shapes, field types, nullability, constraints
2. **Validation rules** — what constitutes valid vs. invalid, with specific error codes
3. **Behavioral contracts** — what happens on success, failure, and edge cases
4. **Boundary rules** — what crosses the boundary and what stays internal
5. **Test scenarios** — concrete, named, observable behaviors that prove the spec

## Non-goals

- Changing the product vision from `valoric-launch`
- Adding new features beyond what's needed to ship
- Framework or library selection (that's implementation)
- UI copy or visual design (that's DESIGN.md's job)

## Success criteria

- An implementer can write code from these specs without asking "what type is this?" or "what happens if...?"
- Every spec has at least one positive scenario and one negative/failure scenario
- All existing tests continue to pass
- New tests cover every scenario in every spec
