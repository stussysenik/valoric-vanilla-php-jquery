# ADR-012: Deploy Runbook (Fly.io)

The publish loop is proven end-to-end through the real Docker/nginx stack
(see commit `aea4a22`). This runbook gets it to `valoric.fly.dev`.

## Prerequisites

- Fly account + `flyctl` installed
- Stripe account (for billing) — leave keys blank to disable billing

## Steps

```bash
# 1. Create the app + persistent volume (one-time)
fly apps create valoric            # skip if app already exists
fly volume create valoric_data -s 1 # 1GB persistent disk for DB + sites
fly volume create valoric_sites -s 1

# 2. Set secrets (NEVER commit these)
fly secrets set APP_SECRET="$(openssl rand -hex 32)"
fly secrets set APP_DOMAIN="valoric.fly.dev"
# Optional billing — without these, billing is disabled and the app works:
# fly secrets set STRIPE_SECRET_KEY=sk_live_...
# fly secrets set STRIPE_PUBLISHABLE_KEY=pk_live_...
# fly secrets set STRIPE_WEBHOOK_SECRET=whsec_...
# fly secrets set STRIPE_PRICE_STARTER=price_...
# fly secrets set STRIPE_PRICE_PRO=price_...
# fly secrets set STRIPE_PRICE_AGENCY=price_...

# 3. Deploy
fly deploy

# 4. Verify
curl https://valoric.fly.dev/                       # SPA shell (200)
# Register a user in the UI, publish a recipe, then:
curl -I https://valoric.fly.dev/sites/site-1/       # published site (200)
```

## Why these choices

- **Path-based site URLs** (`/sites/{subdomain}`): the free `*.fly.dev`
  domain can't do wildcard DNS, so subdomain URLs (`site.fly.dev`)
  wouldn't resolve. Path URLs work on any domain with zero DNS config.
- **Persistent volume at `/app/data`**: `DB_PATH` and `SITES_PATH` point
  here, so the database and published sites survive deploys. Without this,
  every `fly deploy` wipes published sites.
- **nginx serves sites directly** (not through the SPA): see
  `docker/nginx.conf` `/sites/` location. Static HTML, fast, correct CSP.

## Rollback

```bash
fly deployments list
fly revert <deployment-id>
```

The database is backward-compatible (additive schema only) within a
deploy; a revert restores the prior image + its code path.
