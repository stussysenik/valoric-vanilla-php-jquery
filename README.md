# Valoric Vanilla PHP jQuery

Recipes become escaped HTML through one PHP renderer with no build step.

**Reviewed 2026-11-27** · 2026-08-17 → 2026-08-20 · 19 commits

- **What it is** — PHP site builder with a jQuery drag-and-drop studio, SQLite storage, versioning, and a publish loop.
- **Focus** — Removes bundler and framework overhead from generation, export, and deployment.
- **Learning outcome** — Compose a recipe, publish it to a live URL, and roll back through recorded site versions.
- **Innovation** — `DocumentRenderer` is the single deterministic seam: an identical recipe always yields identical escaped HTML, so export and publish share one path.
- **Build** — 3 days, 19 commits

## Screenshots / evidence

No captured visual surface — only vendored library diagrams exist; no studio screenshot was captured.

## Run

```bash
composer install
./run.sh
./run.sh 9000
composer test
composer lint
php -S 127.0.0.1:8033 -t public public/router.php
```

## Details

- PHP >= 8.1 with SQLite; blank Stripe keys disable billing and leave the rest working.
