# Spec: Billing & Entitlements — Stripe Contract, Webhook Verification, Plan Enforcement

## Type Contracts

### PlanId
```typescript
type PlanId = "starter" | "pro" | "agency"
```
Closed union. The free tier is implicit (no subscription) and is NOT a PlanId.

### Plan
```typescript
type Plan = {
  id: PlanId
  name: string & { minLen: 1, maxLen: 40 }
  price_monthly: int & Positive       // in cents (e.g., 900 = $9.00)
  price_yearly: int & Positive        // in cents
  sites_limit: int & NonNegative | -1  // -1 means unlimited
  ai_generations_limit: int & NonNegative | -1
  exports_limit: int & NonNegative | -1
  publishing_enabled: boolean
  white_label: boolean
  priority_support: boolean
}
```

### Plan Catalog (fixed at launch)
```typescript
const PLAN_CATALOG: Record<PlanId, Plan> = {
  starter: {
    id: "starter",
    name: "Starter",
    price_monthly: 900,        // $9/mo
    price_yearly: 9000,        // $90/yr
    sites_limit: 3,
    ai_generations_limit: 10,
    exports_limit: -1,         // unlimited
    publishing_enabled: false,
    white_label: false,
    priority_support: false,
  },
  pro: {
    id: "pro",
    name: "Pro",
    price_monthly: 2900,       // $29/mo
    price_yearly: 29000,       // $290/yr
    sites_limit: 25,
    ai_generations_limit: 100,
    exports_limit: -1,
    publishing_enabled: true,
    white_label: false,
    priority_support: false,
  },
  agency: {
    id: "agency",
    name: "Agency",
    price_monthly: 7900,       // $79/mo
    price_yearly: 79000,       // $790/yr
    sites_limit: -1,           // unlimited
    ai_generations_limit: -1,
    exports_limit: -1,
    publishing_enabled: true,
    white_label: true,
    priority_support: true,
  },
}
```

### SubscriptionStatus
```typescript
type SubscriptionStatus =
  | "none"            // no subscription (free tier)
  | "active"          // subscription is live
  | "past_due"        // payment failed, grace period
  | "canceled"        // subscription canceled, still active until period end
  | "unpaid"          // payment failed, grace period expired
  | "trialing"        // in trial period
```

### Entitlement
```typescript
type Entitlement = {
  workspace_id: WorkspaceId
  plan: PlanId | null              // null = free tier
  status: SubscriptionStatus
  current_period_end: ISO8601Timestamp | null
  grace_period_end: ISO8601Timestamp | null
  sites_used: int & NonNegative
  ai_generations_used: int & NonNegative
  exports_used: int & NonNegative
  stripe_customer_id: string | null
  stripe_subscription_id: string | null
}
```

### CheckoutSession
```typescript
type CheckoutSession = {
  url: string                       // Stripe Checkout URL to redirect to
  session_id: string                // Stripe session id (for reconciliation)
}
```

### WebhookEvent
```typescript
type WebhookEvent = {
  id: string                        // Stripe event id (evt_...)
  type: string                      // event type
  data: Record<string, unknown>     // event payload
  created: int                      // Unix timestamp
}
```

### EntitlementDecision
```typescript
type EntitlementDecision =
  | { allowed: true }
  | { allowed: false; reason: EntitlementReason; upgrade_to?: PlanId }
```

### EntitlementReason
```typescript
type EntitlementReason =
  | "LIMIT_SITES"
  | "LIMIT_AI_GENERATIONS"
  | "LIMIT_EXPORTS"
  | "FEATURE_NOT_AVAILABLE"    // e.g., publishing on free tier
  | "SUBSCRIPTION_EXPIRED"
  | "SUBSCRIPTION_PAST_DUE"
```

## Behavioral Contracts

### Plan Entitlement Checks

Before every gated operation, the entitlement service evaluates:

```
function check(entitlement: Entitlement, action: Action): EntitlementDecision
```

| Action | Check |
|---|---|
| Create project | `sites_used < sites_limit` (or limit is -1) AND status allows |
| Generate AI | `ai_generations_used < ai_generations_limit` (or limit is -1) |
| Export | `exports_used < exports_limit` (or limit is -1) |
| Publish | `publishing_enabled == true` AND status is `active` or `trialing` |
| White-label | `white_label == true` AND status is `active` |

**Status-based access:**
- `active`, `trialing`: full access
- `past_due`: read-only + upgrade prompt (grace period: 7 days)
- `canceled`: access until `current_period_end`, then downgraded to free
- `unpaid`: read-only after grace period, data preserved for 30 days
- `none`: free tier limits

**Free tier (no subscription) implicit limits:**
- sites_limit: 3
- ai_generations_limit: 3
- exports_limit: -1 (unlimited)
- publishing_enabled: false
- white_label: false

### Stripe Checkout

1. Server receives `{ action: "subscribe", plan: PlanId }`
2. Server validates the plan exists
3. Server validates the workspace doesn't already have an active subscription to the same plan
4. Server creates a Stripe Checkout Session:
   - mode: `subscription`
   - customer: existing `stripe_customer_id` or new customer created
   - line_items: the price for the selected plan
   - success_url: `{app_url}/#/billing/success?session={CHECKOUT_SESSION_ID}`
   - cancel_url: `{app_url}/#/billing/cancel`
   - metadata: `workspace_id`, `plan_id`
   - client_reference_id: workspace_id (string)
   - allow_promotion_codes: true
5. Server returns `{ url: <checkout_url> }`
6. Client redirects to `url`
7. Stripe handles payment
8. Stripe redirects to success_url on completion
9. Entitlement is activated by webhook, NOT by the redirect

**Critical:** The success redirect does NOT activate the subscription. Only a verified webhook event can change entitlements.

### Stripe Customer Portal

1. Server receives `{ action: "portal" }`
2. Server looks up `stripe_customer_id` for the workspace
3. Server creates a Portal Session with `return_url`
4. Server returns `{ url: <portal_url> }`
5. Client redirects

### Webhook Processing

1. Receive raw payload + `Stripe-Signature` header
2. Verify signature using webhook secret (if verification fails → HTTP 400, log warning)
3. Check event id against processed events table (if already processed → HTTP 200, no-op)
4. Process by event type:

**checkout.session.completed:**
- Extract `client_reference_id` (workspace_id) and `customer` (stripe_customer_id)
- Extract subscription ID from the session
- Create or update subscription record
- Set entitlement to `active`
- Store stripe_customer_id and stripe_subscription_id
- Record the processed event id

**customer.subscription.updated:**
- Find workspace by stripe_subscription_id
- Update plan if changed (map price_id → PlanId)
- Update status
- Update current_period_end
- Record the processed event id

**customer.subscription.deleted:**
- Find workspace by stripe_subscription_id
- Set status to `canceled`
- Do NOT downgrade immediately — honor `current_period_end`
- Record the processed event id

**invoice.payment_failed:**
- Find workspace by stripe_subscription_id
- Set status to `past_due`
- Set grace_period_end to now + 7 days
- Record the processed event id

5. Return HTTP 200 (even for unhandled event types — acknowledge receipt)
6. If processing fails internally, return HTTP 500 (Stripe will retry)

**Idempotency:** Every processed event id is stored. Receipt of a duplicate event returns 200 without reprocessing.

### Grace Period Policy

| State | Duration | Access Level |
|---|---|---|
| `past_due` | 7 days | Read-only + upgrade prompt |
| `unpaid` (after grace) | 30 days | Account frozen, data preserved |
| `after 30 days unpaid` | — | Data subject to deletion per retention policy |
| `canceled` | Until period end | Full access until period end |

### Counter Management

Counters (`sites_used`, `ai_generations_used`, `exports_used`) are:
- Incremented at the point of action (before the action executes)
- Decmented when a project is deleted (sites_used -= 1)
- Reset on plan upgrade (NOT on downgrade — lifetime counters)
- Never exceed the plan limit (checked before increment)

## Scenarios

### Scenario: Free tier user can create up to 3 projects
- **GIVEN** a workspace with no subscription
- **WHEN** 3 projects are created
- **THEN** all 3 succeed
- **AND** attempting a 4th returns `{ error: "LIMIT_SITES", upgrade_to: "starter" }`

### Scenario: Starter plan user can create up to 3 projects
- **GIVEN** a workspace on the starter plan
- **WHEN** 3 projects are created
- **THEN** all 3 succeed
- **AND** attempting a 4th returns `{ error: "LIMIT_SITES", upgrade_to: "pro" }`

### Scenario: Pro plan user can publish
- **GIVEN** a workspace on the pro plan
- **WHEN** publish is attempted
- **THEN** it succeeds

### Scenario: Free tier user cannot publish
- **GIVEN** a workspace with no subscription
- **WHEN** publish is attempted
- **THEN** the response is `{ error: "FEATURE_NOT_AVAILABLE", upgrade_to: "pro" }`

### Scenario: Checkout session creation succeeds
- **GIVEN** an authenticated workspace on the free tier
- **WHEN** subscribe is called with plan "pro"
- **THEN** a Stripe Checkout Session is created
- **AND** the response includes a redirect URL
- **AND** the workspace subscription status is still "none" (not activated yet)

### Scenario: Checkout success redirect does NOT activate subscription
- **GIVEN** a user completes Stripe Checkout
- **WHEN** Stripe redirects to the success URL
- **THEN** the workspace is NOT yet active
- **AND** the UI shows a "processing" state
- **AND** activation happens only when the webhook is received and verified

### Scenario: Webhook activates subscription after verified checkout
- **GIVEN** a completed checkout
- **WHEN** a verified `checkout.session.completed` webhook is received
- **THEN** the workspace entitlement is set to "active"
- **AND** the plan is set to the purchased plan
- **AND** stripe_customer_id and stripe_subscription_id are stored

### Scenario: Duplicate webhook event is ignored
- **GIVEN** a webhook event with id `evt_abc123` was already processed
- **WHEN** the same event is received again
- **THEN** the response is HTTP 200
- **AND** no entitlement change occurs
- **AND** no duplicate records are created

### Scenario: Invalid webhook signature is rejected
- **GIVEN** a webhook request with an invalid or missing signature
- **WHEN** signature verification is attempted
- **THEN** the response is HTTP 400
- **AND** no processing occurs
- **AND** a warning is logged (without logging the payload)

### Scenario: Payment failure triggers grace period
- **GIVEN** an active subscription
- **WHEN** an `invoice.payment_failed` webhook is received
- **THEN** the status changes to "past_due"
- **AND** grace_period_end is set to now + 7 days
- **AND** the workspace retains read access

### Scenario: Subscription cancellation honors period end
- **GIVEN** an active pro subscription with 15 days remaining
- **WHEN** a `customer.subscription.deleted` webhook is received
- **THEN** the status changes to "canceled"
- **AND** the workspace retains pro access for 15 more days
- **AND** after period end, the workspace is downgraded to free tier

### Scenario: AI generation counter increments and is enforced
- **GIVEN** a workspace on free tier (limit: 3)
- **WHEN** 3 AI generations are used
- **THEN** the 4th returns `{ error: "LIMIT_AI_GENERATIONS", upgrade_to: "starter" }`

### Scenario: Downgrading does not delete projects
- **GIVEN** a workspace on pro plan with 10 projects
- **WHEN** the subscription is downgraded to starter (limit: 3)
- **THEN** all 10 projects are preserved
- **AND** the workspace cannot create new projects until count is below 3
- **AND** existing projects remain accessible and editable

### Scenario: Entitlement check is performed before every gated action
- **GIVEN** any gated action (create, generate, export, publish)
- **WHEN** the action is requested
- **THEN** the entitlement service is consulted BEFORE any domain logic runs
- **AND** if denied, the action does not execute
- **AND** the response includes the specific reason and upgrade path
