## ADDED Requirements

### Requirement: Subscription tiers
The billing system SHALL support three tiers: Starter ($9/mo, 3 sites), Pro ($29/mo, 25 sites), Agency ($79/mo, unlimited sites).

#### Scenario: Tier features
- **WHEN** user views pricing
- **THEN** all three tiers SHALL be displayed with their limits and price

### Requirement: Stripe Checkout
The billing system SHALL create a Stripe Checkout session for subscription creation.

#### Scenario: Create checkout session
- **WHEN** user selects a plan and clicks "Subscribe"
- **THEN** a Stripe Checkout session SHALL be created and user redirected to Stripe

#### Scenario: Checkout success
- **WHEN** Stripe webhook confirms payment
- **THEN** the user's tier SHALL be upgraded in the database

#### Scenario: Checkout cancel
- **WHEN** user cancels at Stripe
- **THEN** their tier SHALL remain unchanged

### Requirement: Webhook handling
The billing system SHALL handle Stripe webhook events for `checkout.session.completed` and `customer.subscription.deleted`.

#### Scenario: Subscription created
- **WHEN** `checkout.session.completed` webhook received
- **THEN** user tier SHALL be set to the purchased plan

#### Scenario: Subscription cancelled
- **WHEN** `customer.subscription.deleted` webhook received
- **THEN** user tier SHALL be downgraded to Starter

### Requirement: Tier enforcement
The billing system SHALL check the user's tier before allowing site creation.

#### Scenario: Within limit
- **WHEN** user is under their tier limit
- **THEN** site creation SHALL proceed

#### Scenario: At limit
- **WHEN** user is at their tier limit
- **THEN** site creation SHALL be blocked with upgrade prompt
