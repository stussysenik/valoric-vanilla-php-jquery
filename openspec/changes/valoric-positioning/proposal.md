# Proposal: Valoric Positioning — What We Sell, To Whom, And Why Now

## The Question

We have a deterministic site engine, a recipe catalog, a patch system, Stripe billing, agent infrastructure, and a polished studio UI. But if someone asks "what is Valoric and why should I pay for it?" — the answer is scattered across four layers of specs. This change nails the positioning in one place, so every future spec decision has a North Star.

## What We Sell

**Valoric is a website factory for people who build sites for others.**

Not a website builder for small business owners. Not a design tool. Not a no-code platform. A factory — where the output is production-ready HTML, the operators are freelancers and agencies, and the product is a finished site a client can use immediately.

## The Customer

### Primary: The freelance web generalist

- Builds 2-8 sites per month for small business clients
- Knows enough HTML/CSS to be dangerous but doesn't want to start from scratch
- Currently cobbles together: a WordPress theme + page builder + custom CSS, or a Webflow subscription they resell to clients
- Pains: every site takes too long, the output looks generic, client revisions are painful, hosting is a recurring headache they can't control
- Wants: to produce something that looks intentional in under an hour, hand off clean HTML the client can host anywhere, and look like a pro

### Secondary: The small agency

- 2-10 people, builds sites as part of branding/marketing engagements
- Needs consistency across client work and the ability to onboard junior designers
- Pains: maintaining quality at scale, white-label handoff, rework from miscommunication
- Wants: a repeatable process, a recipe library they can curate, portable output they're not locked into

### Tertiary: The developer who hates design

- Backend/full-stack developer who occasionally needs a frontend
- Pains: CSS is slow, design decisions feel arbitrary, they want the computer to make the visual choices
- Wants: describe what they need, get a clean site, move on

## The Value Proposition

**From a sentence to a site in minutes, not days.**

1. Pick a recipe that matches the business type
2. Describe the business in plain language
3. Valoric generates a complete, multi-section site with intentional visual design
4. Tweak parameters (colors, sections, content) with instant live preview
5. Export production-ready HTML or publish with one click

The key word is **intentional**. Every output looks like someone made deliberate choices — because the grammar + recipe system encodes real design decisions, not random generation.

## Why Pay For It?

| Free alternatives | Their limitation | Valoric's answer |
|---|---|---|
| Wix / Squarespace | Locked into their hosting, generic templates, monthly fees forever | Portable HTML you own and host anywhere |
| Webflow | Steep learning curve, lock-in, overkill for simple sites | Describe what you need, get HTML in seconds |
| WordPress + theme | Bloated, security headaches, slow, design inconsistency | Deterministic output, zero maintenance, no database |
| Figma-to-code | Requires design skills, produces messy code | Starts from structured recipes, produces clean HTML |
| AI website builders (Durable, etc.) | Generic output, no control, no ownership | Deterministic + optional AI, full parameter control, you own the HTML |

## What We're NOT Selling

- **A hosted website platform.** Publishing is available but secondary. The core product is the HTML artifact.
- **A design tool.** No canvas, no drag-and-drop, no "move this 2px to the left."
- **A no-code platform.** This is code-aware tooling for people comfortable with HTML/CSS concepts.
- **A CMS.** The output is static HTML. No admin panel, no content management.
- **An AI company.** AI is an optional copilot. The deterministic engine works fully without it.

## Pricing Psychology

The pricing anchors on the value of **one client project**, not on SaaS feature checkboxes.

- A freelance web generalist charges $2,000-$5,000 for a simple business site
- Valoric costs $29/month (Pro tier) — it pays for itself on the first project
- The limiting factor isn't the tool — it's how many sites they can ship

**Starter ($9/mo)** — Testing the waters, 3 sites, enough to validate the workflow
**Pro ($29/mo)** — The freelancer's daily driver, 25 sites, publishing unlocked
**Agency ($79/mo)** — Unlimited sites, white-label, priority AI generation

The tiers limit **volume** (sites) and **capability** (publishing, white-label), not features within a site. Every tier gets the full grammar, all palettes, all sections.

## The One-Liner

**"Valoric generates production-ready websites from a sentence — deterministic, portable, and yours to host anywhere."**

## Competitive Moat

1. **Determinism** — Same input always produces the same output. Testable, reviewable, repeatable. No AI hallucination in the core path.
2. **Portability** — The output is a single HTML file with CDN dependencies. Host it on Netlify, S3, a $5 VPS, or hand it to a developer. No lock-in.
3. **Ownership** — The user owns the output. Always. No "export" feature gate on the free tier.
4. **Speed** — Prompt to preview in under 30 seconds. Not a 30-minute design session.
5. **Taste** — The recipe system encodes real design decisions (typography rhythm, spacing density, color psychology) that generic templates don't.

## Success Criteria

- A visitor lands on the Valoric landing page and within 10 seconds knows:
  - What the product does
  - Who it's for
  - Why it's different from alternatives
  - What it costs
- The positioning is referenceable by all future specs — no feature decision contradicts it
- The sales page (Landing view in the studio) communicates this without requiring a demo
- A new user can produce a credible site in their first session without reading documentation
