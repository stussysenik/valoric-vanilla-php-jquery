## ADDED Requirements

### Requirement: Plan entitlements
The system SHALL represent plan capabilities and limits independently from UI copy and pricing display.

#### Scenario: Entitlement check
- **WHEN** a user attempts an action
- **THEN** the domain entitlement service SHALL decide whether the workspace may perform it

### Requirement: Subscription checkout
The billing integration SHALL create Stripe Checkout Sessions in subscription mode using server-side configuration and dynamic payment methods.

#### Scenario: Start checkout
- **WHEN** an authenticated user chooses a plan
- **THEN** the server SHALL create a Checkout Session and return a redirect URL without exposing a secret key

### Requirement: Customer portal
The system SHALL provide a Stripe Customer Portal link for eligible customers to manage payment methods, upgrades, downgrades, and cancellation.

### Requirement: Verified webhook sync
The system SHALL verify Stripe webhook signatures, process relevant subscription events idempotently, and update entitlements from verified event data.

#### Scenario: Completed checkout
- **WHEN** a verified checkout completion event is received
- **THEN** the matching workspace entitlement SHALL be activated

#### Scenario: Duplicate event
- **WHEN** the same event id is received again
- **THEN** it SHALL not duplicate records or apply a second transition

#### Scenario: Cancellation
- **WHEN** a verified subscription cancellation or non-payment state is received
- **THEN** access SHALL follow the configured grace-period policy and be visible to the user

### Requirement: Tax readiness
The launch SHALL document and configure Stripe Tax and active registrations before enabling automatic tax collection for real customers.
