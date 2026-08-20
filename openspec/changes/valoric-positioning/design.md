# Design: Valoric Positioning Architecture

## Positioning Statement

Valoric is a **deterministic website factory** for freelance web generalists, small agencies, and code-aware professionals who build sites for clients. It turns a business description into a production-ready, portable HTML website in minutes — without a build step, without lock-in, and without requiring design skills.

The product is the **HTML artifact**. Everything else — the studio, the recipes, the AI copilot, the publishing — serves the goal of producing that artifact faster and better.

## Positioning Matrix

```
                    LOW CONTROL                         HIGH CONTROL
                    ┌─────────────────────────────────────────────┐
  LOW               │                                             │
  EFFORT            │  Durable, Hostinger AI builder              │
                    │  "Answer questions, get a site"              │
                    │                                             │
                    │                                             │
                    │                    VALORIC                   │
                    │              "Describe → Get HTML"           │
                    │                                             │
  HIGH              │  Webflow, WordPress + page builder           │
  EFFORT            │  "Full control, steep learning curve"        │
                    │                                             │
                    └─────────────────────────────────────────────┘
```

Valoric sits in the sweet spot: **low effort, high control**. Low effort because describing a business is the cheapest possible input. High control because the output is parameterized, editable, and portable HTML.

## Customer Segments

### Segment 1: Freelance Web Generalist (primary, ~60% of revenue)

**Profile:** Solo practitioner or 1-2 person shop. Builds 2-8 sites/month. Mix of referrals and repeat clients. Charges $1,500-$5,000 per site.

**Current workflow:** Starts from a WordPress theme or Webflow template, customizes colors and content, fights with responsive breakpoints, delivers.

**Switching trigger:** Tired of template sameness. Client says "I want something unique." Realizes they spend more time on setup than on the actual design.

**What makes them stay:** Speed + quality of output. If Valoric produces a site that looks better than what they'd build from scratch in 3 hours, they'll never leave.

**Willingness to pay:** $29-79/month. Pays for itself on the first project.

### Segment 2: Small Agency (secondary, ~25% of revenue)

**Profile:** 2-10 people. Design + marketing + branding. Sites are part of larger engagements, not the whole thing.

**Current workflow:** Junior designer builds in Figma, developer builds in WordPress/Webflow, senior reviews and sends back for revisions.

**Switching trigger:** Inconsistent quality across juniors. Too much time lost in review cycles.

**What makes them stay:** Repeatable process + white-label + team features (future).

**Willingness to pay:** $79-199/month. Replaces a Webflow team plan.

### Segment 3: Developer Who Hates Design (tertiary, ~15% of revenue)

**Profile:** Backend/full-stack developer. Builds internal tools, MVPs, side projects. Occasionally needs a frontend.

**Current workflow:** Copies a Tailwind UI template, customizes, feels dirty about it.

**Switching trigger:** Needs a landing page for a side project and doesn't want to spend a weekend on it.

**What makes them stay:** Speed. Describe the project, get HTML, deploy, move on.

**Willingness to pay:** $9-29/month. Occasional use.

## Jobs To Be Done

### Job 1: "I just got a new client and need to show progress fast"
- **Firing event:** Client says "can you have something by Friday?"
- **Hiring event:** Valoric can produce a credible draft in the first meeting
- **Metric:** Time from "I have a new client" to "I have something to show them"

### Job 2: "My current process makes every site look the same"
- **Firing event:** Client says "this looks like the last site you built"
- **Hiring event:** Valoric's recipes produce genuinely different visual identities
- **Metric:** Visual distinctiveness across projects (measurable via palette/tone/module variation)

### Job 3: "I'm tired of fighting with responsive breakpoints"
- **Firing event:** The site looks broken on a client's phone during a presentation
- **Hiring event:** Valoric's output is responsive by construction (Tachyons + deterministic layout)
- **Metric:** Zero responsive bugs reported by clients

### Job 4: "I want to hand off a site the client can actually maintain"
- **Firing event:** Client calls 6 months later asking for a change, and the WordPress site has 47 plugins with 3 security vulnerabilities
- **Hiring event:** Valoric hands off static HTML — secure by default, hostable anywhere
- **Metric:** Client satisfaction with handoff deliverable

## Positioning Constraints (what this means for the product)

### 1. The output is the product
Every feature decision asks: "Does this improve the HTML artifact?" Features that improve the studio experience but not the output are secondary.

### 2. Speed is a feature
If generating a site takes more than 60 seconds, we've lost the "minutes, not days" promise. The deterministic fallback must be instant. AI is the slow path (but higher ceiling).

### 3. Portable > Hosted
Publishing is a convenience, not the core. The export experience must be at least as good as the publishing experience. We never gate export behind a paywall.

### 4. Deterministic > Random
AI-suggested patches must be previewable and reversible. The core render path is 100% deterministic. No one should ever be surprised by what the system generated.

### 5. Code-aware > No-code
We don't hide HTML/CSS concepts. We make them accessible. Our users are comfortable with "palette", "tone", "sections" — visual design vocabulary. They don't need a "what is a div?" explainer.

## Messaging Hierarchy

For any piece of communication (landing page, onboarding, email):

1. **Headline:** What it does → "Build a professional website in seconds"
2. **Sub-headline:** Who it's for + why it's different → "Describe your business. Get production-ready HTML. No code, no designer, no friction."
3. **Proof:** Show the output → Recipe preview gallery, before/after, time-to-site counter
4. **Differentiator:** Why Valoric over alternatives → "Deterministic, portable, yours to host anywhere"
5. **CTA:** What to do next → "Start Free Trial" (3 free generations, no credit card)

## Positioning In Specs

This positioning constrains future specs:

| Spec Area | Constraint from Positioning |
|---|---|
| Recipe system | Must produce visually distinct outputs across recipes. No two recipes should look like the same site with different colors. |
| Generation | Must be < 60 seconds end-to-end. The deterministic fallback must be < 5 seconds. |
| Export | Must be available on all tiers. The exported HTML must be self-contained and hostable without Valoric. |
| Publishing | Secondary to export. Publishing convenience, not lock-in. |
| AI features | Must always produce reviewable, reversible patches. No black-box generation. |
| Billing | Tiers limit volume (sites), not quality. A Starter user's sites look as good as Agency user's sites. |
| Agent infrastructure | Serves the "factory" metaphor — deterministic, repeatable, headless-operable. |

## Non-Goals (positioning)

These are explicitly not Valoric's market:

- **B2C solopreneurs who want to DIY their first website** → That's Squarespace/Wix territory. Our tool assumes professional intent.
- **Enterprise marketing teams** → That's Contentful/Storyblok territory. We don't have CMS, workflows, or governance.
- **Design-first creatives** → That's Framer/Webflow territory. We don't have animation, interactions, or pixel-level control.
- **E-commerce stores** → That's Shopify territory. We don't have checkout, inventory, or payments in the generated sites.
