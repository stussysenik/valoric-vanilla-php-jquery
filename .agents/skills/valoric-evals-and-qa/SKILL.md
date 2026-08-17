---
name: valoric-evals-and-qa
description: Automated quality assurance, regression auditing, design contract verification, and headless evaluations for Valoric. Use when validating UI/UX polish, token fidelity, or regression testing.
---

# Valoric Evals & QA Automation

## Quality Gates

Before declaring any feature complete or merging code, execute the full autonomous evaluation pipeline:

```bash
# 1. Agent headless evaluations
./bin/valoric-agent eval

# 2. PHPUnit backend suites
composer test

# 3. Vitest frontend & design system tests
npm test

# 4. Code quality & linting
npm run lint && composer lint
```

## Visual Quality Contract

1. **Hierarchy & Scannability**: Ensure headlines (`lh-title`), copy (`lh-copy`), and actions (`lh-solid`) strictly follow `DESIGN.md`.
2. **Multi-Viewport Guarantee**: Check all components render flawlessly in Desktop (100%), Tablet (768px), and Mobile (375px).
3. **No Silent Failures**: All network requests, generations, refinements, and modal states must report status visually via toasts or inline status indicators.
4. **Keyboard Ergonomics**: `⌘K` for Command Palette, `⌘↵` for Generate, `⌘S` for Save, `⌘U` for Source View, `Esc` for Dismissal.
