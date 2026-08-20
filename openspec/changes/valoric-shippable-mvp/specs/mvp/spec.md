# Shippable MVP Spec

## ADDED Requirements

### Free Tier

**Requirement:** Unauthenticated users SHALL be able to generate up to 2 sites without payment.

*GIVEN* a new user with 0 generations
*WHEN* they generate their first site
*THEN* it SHALL succeed without requiring payment
*AND* their generation count SHALL increment to 1

*GIVEN* a user who has generated 2 sites
*WHEN* they attempt a 3rd generation
*THEN* a paywall SHALL be shown
*AND* no site SHALL be generated until payment is made

**Requirement:** Free tier SHALL require email verification.

*GIVEN* a new user
*WHEN* they register
*THEN* a verification email SHALL be sent
*AND* free generations SHALL only be available after email is verified

### Credit System

**Requirement:** Users SHALL purchase credits via credit card.

*GIVEN* a verified user with 0 credits
*WHEN* they click "Buy credits" and complete a $5 Stripe payment
*THEN* their credit balance SHALL increase by 50 (50 generations)
*AND* a confirmation SHALL be shown

**Requirement:** Each generation SHALL cost exactly 1 credit.

*GIVEN* a user with 5 credits
*WHEN* they generate a site
*THEN* their balance SHALL decrease to 4
*AND* the generated site SHALL be returned

**Requirement:** Credit balance SHALL be visible in the UI.

*GIVEN* a logged-in user
*WHEN* they view the dashboard or editor
*THEN* their current credit balance SHALL be displayed

### Direct Payments

**Requirement:** Payment SHALL be processed via Stripe PaymentIntent without leaving the app.

*GIVEN* a user initiating a purchase
*WHEN* they enter card details
*THEN* the payment SHALL be processed via Stripe.js inline card element
*AND* success/failure SHALL be shown within the same view

**Requirement:** Failed payments SHALL not grant credits.

*GIVEN* a payment that fails (declined card, network error)
*WHEN* Stripe returns a failure
*THEN* no credits SHALL be added
*AND* the user SHALL see a clear error message

### One-Click Export

**Requirement:** Users SHALL be able to download their generated site as a .zip file.

*GIVEN* a generated site
*WHEN* the user clicks "Export"
*THEN* a .zip file SHALL be downloaded containing:
- `index.html` (complete, self-contained)
- `style.css` (all styles inline or separate)
- Any required assets (images as URLs or downloaded)

**Requirement:** The exported site SHALL work offline without Valoric.

*GIVEN* a downloaded .zip
*WHEN* opened on any static host (or file://)
*THEN* the site SHALL render correctly
*AND* all content SHALL be present
*AND* only external dependencies SHALL be Google Fonts CDN and Tachyons CDN

### BYOK as Optional

**Requirement:** Users MAY provide their own API key as an alternative to credits.

*GIVEN* a user who has configured an API key in settings
*WHEN* they generate a site
*THEN* their API key SHALL be used (not Valoric's)
*AND* no credits SHALL be consumed

*GIVEN* a user with no API key and no credits
*WHEN* they attempt to generate
*THEN* they SHALL be prompted to buy credits or add an API key

### Auth Simplification

**Requirement:** Registration SHALL NOT require an API key.

*GIVEN* a new user registering
*WHEN* they complete registration
*THEN* they SHALL NOT be asked for an API key
*AND* they SHALL immediately have access to 2 free generations
