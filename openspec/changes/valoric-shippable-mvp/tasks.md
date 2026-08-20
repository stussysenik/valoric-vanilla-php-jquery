## Shippable MVP — Implementation Tasks

### 1. Credit System

- [ ] 1.1 Add `credits` (integer, default 0) and `free_generations_used` (integer, default 0) columns to users table
- [ ] 1.2 Create migration: `ALTER TABLE users ADD COLUMN credits INTEGER DEFAULT 0` (SQLite-compatible)
- [ ] 1.3 Create `src/Credits.php`: `balance($userId)`, `consume($userId, $amount)`, `add($userId, $amount)`
- [ ] 1.4 Write tests: credit balance accurate, consume fails if insufficient, add increases balance

### 2. Stripe PaymentIntent Integration

- [ ] 2.1 Modify `src/Billing.php`: add `createPaymentIntent($amount)` returning client_secret
- [ ] 2.2 Create `api.php` endpoint `credits-buy`: creates PaymentIntent for selected amount
- [ ] 2.3 Create `api.php` endpoint `credits-balance`: returns current user's credit balance
- [ ] 2.4 Create `api.php` endpoint `stripe-webhook`: confirms payment, adds credits
- [ ] 2.5 Minimum purchase $5 (50 credits). Options: $5, $10, $25, $50.
- [ ] 2.6 Write tests: payment intent created, webhook adds credits, failed payment adds nothing

### 3. Frontend Payment Flow

- [ ] 3.1 Add Stripe.js to `public/index.php`: `https://js.stripe.com/v3/`
- [ ] 3.2 Create "Buy Credits" modal in `app.js` with Stripe card element
- [ ] 3.3 Handle payment submission → confirm PaymentIntent → show success/error
- [ ] 3.4 Display credit balance in dashboard header
- [ ] 3.5 Show "X generations remaining" in editor
- [ ] 3.6 Remove API key prompt from registration flow
- [ ] 3.7 Keep API key in Settings as optional override

### 4. Free Tier Gating

- [ ] 4.1 Modify `generate` handler: check `free_generations_used < 2` OR `credits > 0`
- [ ] 4.2 If free: increment `free_generations_used`, proceed with Valoric's API key
- [ ] 4.3 If paid: consume 1 credit, proceed
- [ ] 4.4 If neither: return error with link to buy credits
- [ ] 4.5 Write tests: free tier works twice, paywall on third, credits bypass paywall

### 5. One-Click Export

- [ ] 5.1 Create `src/Exporter.php`: takes generated HTML, produces .zip with ZipArchive
- [ ] 5.2 Export includes: `index.html` (self-contained), `style.css` (extracted styles)
- [ ] 5.3 Inline critical CSS, keep Google Fonts/Tachyons as CDN links
- [ ] 5.4 Create `api.php` endpoint `export`: returns .zip as binary download
- [ ] 5.5 Add "Export" button to editor view
- [ ] 5.6 Write tests: export produces valid .zip, HTML is self-contained

### 6. Email Verification (Lightweight)

- [ ] 6.1 Add `email_verified` (boolean, default 0) column to users table
- [ ] 6.2 On registration: generate verification token, store in new `tokens` table
- [ ] 6.3 Send verification email via `mail()` or SMTP (use PHPMailer from composer)
- [ ] 6.4 Create `api.php` endpoint `verify-email`: validates token, marks verified
- [ ] 6.5 Free generations only available after verification
- [ ] 6.6 Write tests: unverified user blocked, verified user gets free generations

### 7. Integration & Polish

- [ ] 7.1 Full flow test: register → verify → generate (free) → generate (free) → paywall → buy credits → generate (paid) → export
- [ ] 7.2 Update `README.md` with new onboarding flow
- [ ] 7.3 Update `.env.example` with `STRIPE_PUBLISHABLE_KEY`, server-side `OPENAI_API_KEY`
- [ ] 7.4 Lint pass on all new code
- [ ] 7.5 All existing tests still pass
- [ ] 7.6 Manual QA: complete purchase flow with Stripe test keys
