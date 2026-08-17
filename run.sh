#!/bin/bash
# b2b/run.sh — Start the PHP dev server. No build step. Just run.
set -euo pipefail

PORT="${1:-8033}"
DIR="$(cd "$(dirname "$0")" && pwd)"
PUBLIC_DIR="$DIR/public"
ROUTER="$PUBLIC_DIR/router.php"

# Runtime validation — fail fast before server starts.
if [ ! -d "$PUBLIC_DIR" ]; then
    echo "ERROR: Public directory not found at $PUBLIC_DIR" >&2
    exit 1
fi

if [ ! -f "$ROUTER" ]; then
    echo "ERROR: Router script not found at $ROUTER" >&2
    exit 1
fi

# Lint the router script before launching.
if ! php -l "$ROUTER" >/dev/null 2>&1; then
    echo "ERROR: Router script has syntax errors: $ROUTER" >&2
    php -l "$ROUTER"
    exit 1
fi

echo "Valoric B2B → http://127.0.0.1:${PORT}"
echo "Ctrl+C to stop."
echo ""

php -S "127.0.0.1:${PORT}" -t "$PUBLIC_DIR" "$ROUTER"
