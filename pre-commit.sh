#!/bin/bash
# Pre-commit hook: runs all linters. Blocks commit on failure.

set -e

echo "→ Running PHP lint..."
composer lint -- --no-cache

echo "→ Running JS lint..."
npm run lint

echo "→ Running Prettier check..."
npm run format-check

echo "✓ All checks passed."
