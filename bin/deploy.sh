#!/usr/bin/env bash
#
# bin/deploy.sh — push the proven publish loop to Fly.io in one command.
#
# Prereqs: flyctl installed + `flyctl auth login` done. Then:
#   ./bin/deploy.sh
#
# What it does (see docs/adr/012-deploy-runbook.md for why):
#   1. Creates the app + persistent volumes (idempotent)
#   2. Generates and sets APP_SECRET (you set APP_DOMAIN / Stripe separately)
#   3. Builds and deploys
#   4. Verifies the SPA shell + a health check
#
set -euo pipefail

cd "$(dirname "$0")/.."

log() { echo ""; echo "→ $1"; }

# ── Pre-flight ──────────────────────────────────────────────────────────────
if ! flyctl auth whoami >/dev/null 2>&1; then
    echo "ERROR: not authenticated. Run 'flyctl auth login' first." >&2
    exit 1
fi

# ── 1. App + volumes (idempotent) ───────────────────────────────────────────
log "Ensuring app + persistent volumes exist."
flyctl apps create valoric >/dev/null 2>&1 || true
flyctl volume create valoric_data -s 1 >/dev/null 2>&1 || true

# ── 2. Secrets ──────────────────────────────────────────────────────────────
log "Setting APP_SECRET (skip if already set)."
if ! flyctl secrets list 2>/dev/null | grep -q APP_SECRET; then
    flyctl secrets set APP_SECRET="$(openssl rand -hex 32)"
else
    echo "  APP_SECRET already set — leaving unchanged."
fi

# ── 3. Deploy ───────────────────────────────────────────────────────────────
log "Deploying."
flyctl deploy --remote-only

# ── 4. Verify ───────────────────────────────────────────────────────────────
log "Verifying."
DOMAIN="$(flyctl status --json 2>/dev/null | grep -o '"hostname":"[^"]*"' | head -1 | cut -d'"' -f4)"
DOMAIN="${DOMAIN:-valoric.fly.dev}"
echo "  App: https://${DOMAIN}"
code="$(curl -s -o /dev/null -w '%{http_code}' "https://${DOMAIN}/")"
if [ "$code" = "200" ]; then
    echo "  ✓ SPA shell live (HTTP 200)"
else
    echo "  ✗ unexpected HTTP $code — check 'flyctl logs'" >&2
    exit 1
fi

echo ""
echo "Live. Next: register in the UI and publish a recipe to verify the loop."
echo "Optional: flyctl secrets set STRIPE_* to enable billing."
