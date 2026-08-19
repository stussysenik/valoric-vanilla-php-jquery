# Proposal: Valoric Generative UI

> Status: **Draft** · Replaces static/dummy UI with a dynamic, generating,
> drag-and-drop experience. This is the make-or-break layer — the
> deterministic kernel already works (proven in Session B); the UI is what
> makes someone *feel* the value.

---

## The grilling (read this before building anything)

These are the hard questions. If we can't answer them, the UI is decoration.

### 1. Who is this *precisely* for?

Not "B2B." Too broad. **Solo operators and small service businesses that need
a professional site by Friday and can't spend $5k or learn Webflow.** Roofers,
consultants, restaurants, freelancers. They have a business, a name, maybe a
phone number. They do NOT have a designer, a developer, or patience.

*Test:* if our user can't describe their business in three sentences, we've
designed for the wrong person.

### 2. What's the actual job-to-be-done?

"I need to look legitimate online by the end of the week." Not "I want to
design a website." The job is **arrival**, not craft. Our competitor is not
Webflow — it's doing nothing, or paying an agency, or suffering with a generic
template.

*Test:* measure time from arrival to a site the user would actually show a
customer. If it's not under 5 minutes, we've failed the job.

### 3. Why "generative" instead of a blank canvas?

A blank canvas is a tax on people who don't know what they want. **Generation
is the opposite of a blank canvas** — it hands you 80% done in seconds, from
three sentences. The magic isn't the output; it's the *speed from intent to
something real*. That's the "meta" in meta-frontend: a builder that starts
smart instead of starting empty.

*Test:* the first thing a new user sees after describing their business is a
live, credible site — not a toolbar.

### 4. Where does drag-and-drop fit — and where doesn't it?

Drag-and-drop is the **refinement** layer, not the starting point. The flow is:
**Generate → See it live → Drag to refine.** Generate first (the 80%), then
drag sections to reorder, toggle sections on/off, tweak. Dragging is how you
assert control over something that already exists — it's not how you start from
nothing.

*Test:* can a user publish without ever dragging? Yes. Dragging must be
optional polish, not a prerequisite.

### 5. What does "dynamic" actually mean? (Not animations)

Dynamic means **the UI is alive to input.** Type a business name → the hero
updates. Toggle "Pricing" → the pricing section appears. Drag "Contact" above
"About" → the preview reorders instantly. Nothing is static. Every action has
an immediate, visible consequence. The page builds itself as you watch — that's
the "generating" feeling.

*Test:* if a user can take an action and NOT see a visible change within 300ms,
that interaction is broken.

### 6. Why will someone pay?

**Speed + a clear path to live.** Free: generate and preview. Paid: publish to a
real URL, host it, remove limits. The upgrade moment is natural — "I like this,
I want it live" — not a paywall on curiosity. Pricing is hosting + limits, not
feature-gating the generator.

*Test:* a free user should generate and love the result. Paying should feel like
"take this live," not "unlock the thing I came for."

### 7. What's the biggest risk?

**Generic output.** Deterministic generation can look cookie-cutter. Mitigation:
curated recipes (distinct starting points, not one template), section-level
control, and a live preview that builds trust *before* publish. The preview is
the product — if it looks credible, everything else follows.

---

## Proposal

Replace the current static UI (forms that submit, pages that reload, previews
that feel like an afterthought) with a **generative, drag-and-drop experience**
organized around one principle: **intent → instant live site → refine.**

1. **Generative entry:** a single focused input (business description) that
   produces a live site in under a second. The preview is the hero, not a
   sidebar.
2. **Live, framed preview:** a device-framed preview that updates on every
   change — typing, toggling, dragging. This is where the user *feels* the value.
3. **Drag-and-drop refinement:** sections reorder by drag; sections toggle on
   and off; content edits inline. Optional polish on top of a generated base.
4. **One-action publish:** from the same screen, publish to a live URL. The
   generative loop and the publish loop are the *same screen*, not different
   pages.

## Non-Goals

- Full visual page builder (drag *anything* anywhere) — that's Webflow's game.
- Multi-page sites in v1 — one polished page beats five mediocre ones.
- Accounts-before-value — generate and preview before asking for signup.
- AI chat / conversational UI — the input is structured (form), not chat.

## Success Criteria

- A stranger describes a business and sees a credible live preview in < 5s.
- Every input (type, toggle, drag) produces a visible preview change < 300ms.
- A user can publish to a live URL without leaving the generative screen.
- Drag-and-drop reordering works by pointer *and* keyboard (accessibility).
- The experience passes the "would I show this to a customer" test.
