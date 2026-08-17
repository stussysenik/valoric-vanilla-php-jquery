---
name: valoric-site-generation
description: Automate deterministic prompt-to-site generation, parameter extraction, recipe selection, and module composition in Valoric. Use when generating, customizing, or batching site builds.
---

# Valoric Autonomous Site Generation

## Workflow

1. **Archetype Extraction**: Analyze user intent into one of the 5 canonical archetypes (`restaurant`, `shop`, `portfolio`, `service`, `landing`).
2. **Recipe & Palette Mapping**:
   - `restaurant` → `bistro-signal` / `earth` palette
   - `shop` → `shop-front` / `ocean` palette
   - `portfolio` → `studio-reel` / `mono` palette
   - `service` → `service-launch` / `ocean` palette
   - `landing` → `product-pulse` / `sunset` palette
3. **Structured Parameter Composition**:
   - Ensure all parameters strictly follow `grammar.json` constraints (business name <= 60 chars, tagline <= 120 chars, cta <= 40 chars).
4. **Validation & Headless Verification**:
   - Always run `./bin/valoric-agent validate <payload.json>` or verify through `DocumentValidator`.
5. **Deterministic Output Guarantee**:
   - The same parameter vector must always produce identical semantic HTML without random mutations.
