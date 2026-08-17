# Valoric Autonomous Agent Infrastructure

Valoric is engineered from first principles to be operated by both human builders and autonomous AI agents. The core layout engine, parameter grammar, and recipe catalog are 100% deterministic, allowing programmatic site generation, iterative patch refinement, and headless verification without side effects.

---

## 🤖 Agent Skills System

Located in `.agents/skills/` following the `addyosmani/agent-skills` contract:

| Skill | Path | Description |
|---|---|---|
| `valoric-design-engineering` | `.agents/skills/valoric-design-engineering/` | Visual quality loop, token fidelity, responsive design contract. |
| `valoric-rapid-prototyping` | `.agents/skills/valoric-rapid-prototyping/` | End-to-end tracer-bullet slices, B2B workspaces, and preview workflows. |
| `valoric-site-generation` | `.agents/skills/valoric-site-generation/` | Deterministic prompt-to-site compilation, recipe picking, and parameter vectorization. |
| `valoric-evals-and-qa` | `.agents/skills/valoric-evals-and-qa/` | Continuous evaluation gates, test running, and regression auditing. |

---

## ⚡ Agent CLI Tooling (`./bin/valoric-agent`)

The repository includes a dedicated headless agent runner:

```bash
# 1. Run full headless evaluation suite
./bin/valoric-agent eval

# 2. Programmatically generate a site from a prompt
./bin/valoric-agent generate "Minimalist architecture studio in Tokyo" portfolio

# 3. List all catalog recipes & schemas as JSON
./bin/valoric-agent recipes

# 4. Validate document structure against schema
./bin/valoric-agent validate payload.json
```

---

## 🛡️ Autonomous Quality Gates

Agents must run the 4-tier verification matrix prior to completing any task:

```bash
./bin/valoric-agent eval     # 1. Agent headless runtime verification
composer test                # 2. PHPUnit backend suites (156 tests)
npm test                     # 3. Vitest UI & Design contract suites (17 tests)
npm run lint && composer lint # 4. Strict ESLint + Prettier + PHP_CodeSniffer PSR-12
```
