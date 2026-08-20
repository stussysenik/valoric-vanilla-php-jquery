## Why

The current product requires users to bring their own API key. This is a dead end for revenue. A restaurant owner who needs a website does not have an OpenAI key. Every minute of onboarding friction is a lost customer.

We need a shippable MVP where: user signs up → pays with credit card → generates a site → exports it. No API keys. No external dependencies. No "go set up billing with another company first."

The BYOK model made sense for prototyping. It does not make sense for selling.

## What Changes

- **Credit card payments**: User pays Valoric directly. Valoric provisions LLM access behind the scenes. BYOK becomes an optional power-user feature, not the default.
- **Usage-based credits**: Simple credit system. $1 = ~10 site generations. No complex tier math. Pay-as-you-go.
- **One-click export**: User generates → previews → clicks "Export" → gets a .zip with usable HTML/CSS/JS. No deploy step needed.
- **Remove API key from onboarding**: The "enter your API key" screen is gone from the default flow. Settings still has it for power users.
- **Free tier**: 2 free generations (no credit card). Then paywall. levelsio-style: try it, love it, pay.

## Capabilities

### New Capabilities
- `credit-system`: Simple usage credits. Buy credits, spend credits per generation.
- `direct-payments`: Stripe PaymentIntent (not Checkout). User pays Valoric, Valoric pays OpenAI.
- `one-click-export`: Generated site → .zip download with all assets included.
- `free-tier-gating`: 2 free generations without payment, then paywall.

### Modified Capabilities
- `billing`: Extended from subscription-only to credits + subscription hybrid
- `generate`: Now costs 1 credit (or $0.10). Free tier users get 2 generations free.
- `auth`: Registration flow no longer asks for API key

## Impact

- **Affected code**: `src/Billing.php`, `public/api.php`, `public/assets/app.js`, `public/index.php`
- **New dependencies**: None (Stripe SDK already present)
- **APIs**: New endpoint `credits-buy`, `credits-balance`. Modified `generate` (checks credits).
- **Systems**: Stripe PaymentIntent (not Checkout), credit tracking in SQLite
- **Breaking**: `generate` endpoint now requires auth + credits (was public with optional key)
