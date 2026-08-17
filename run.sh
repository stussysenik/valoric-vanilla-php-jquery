#!/bin/bash
# b2b/run.sh — Start the PHP dev server. No build step. Just run.

PORT="${1:-8033}"
DIR="$(cd "$(dirname "$0")" && pwd)/public"

echo "Valoric B2B → http://127.0.0.1:${PORT}"
echo "Ctrl+C to stop."
echo ""

php -S "127.0.0.1:${PORT}" -t "$DIR" "$DIR/router.php"
