# Valoric — B2B Web Builder

A deterministic site-generation engine. Build professional websites from a quiet, editorial UI — no build step, no framework lock-in. Vanilla PHP backend, vanilla jQuery frontend.

## Quick Start

```bash
# Clone (or cd into the project)
cd valoric-vanilla-php-jquery

# Install PHP dependencies (if not already done)
composer install

# Start the dev server
./run.sh

# → Open http://127.0.0.1:8033
```

That's it. No npm build, no bundler, no transpile step.

## Available Commands

| Command | What it does |
|---|---|
| `./run.sh` | Start the PHP dev server on port **8033** (default) |
| `./run.sh 9000` | Start on a custom port (e.g. `9000`) |
| `composer install` | Install PHP dependencies |
| `composer test` | Run PHPUnit tests |
| `composer lint` | Run PHP_CodeSniffer (style check) |
| `composer lint-fix` | Auto-fix style violations with PHP-CBF |
| `php -S 127.0.0.1:8033 -t public public/router.php` | Manual server start (if you skip `run.sh`) |

## Project Structure

```
.
├── public/              ← Document root (everything served from here)
│   ├── index.php        ← Main HTML shell
│   ├── router.php       ← Front controller / router
│   ├── api.php          ← AJAX API endpoint
│   └── assets/          ← CSS + JS (app.js, style.css)
├── src/                 ← PHP classes (PSR-4: Valoric\)
├── tests/               ← PHPUnit test suite
├── data/                ← SQLite database lives here
├── vendor/              ← Composer dependencies
├── composer.json
├── phpunit.xml
└── run.sh               ← One-command dev server
```

## Requirements

- **PHP >= 8.1** with SQLite extension (`php-sqlite3`)
- **Composer** (for PHP dependencies)

## Environment Configuration

Copy the example file and adjust:

```bash
cp .env.example .env
```

| Variable | Purpose |
|---|---|
| `APP_ENV` | `production` or `development` |
| `APP_SECRET` | Random secret key for sessions/cookies |
| `DB_PATH` | Path to SQLite database (default: `data/valoric.sqlite`) |
| `STRIPE_*` | Optional Stripe billing keys (leave blank to disable) |

Stripe integration is entirely optional. If you don't provide Stripe keys, billing features are disabled and the rest of the app works normally.

## How It Works

1. **`run.sh`** boots PHP's built-in server with `public/` as the document root.
2. Every request hits **`public/router.php`**, which front-controllers traffic to either static assets or the API.
3. **`public/index.php`** renders the HTML shell (nav, modals, script tags).
4. **`public/assets/app.js`** handles all client-side logic via jQuery — routing, views, API calls.
5. **`public/api.php`** receives AJAX requests and delegates to PHP classes in `src/`.
6. **SQLite** (`data/valoric.sqlite`) stores users, projects, and generated sites.

## Development Notes

- **No build step.** Edit `public/assets/app.js` or `public/assets/style.css` and refresh.
- **CSS uses Tachyons** (loaded from CDN) plus custom CSS variables defined in `DESIGN.md`.
- **jQuery 3.7.1** is loaded from CDN — no `npm install` needed for the frontend.
- **PHP_CodeSniffer** enforces coding standards. Run `composer lint` before committing.

## Troubleshooting

| Problem | Fix |
|---|---|
| `Permission denied: ./run.sh` | `chmod +x run.sh` |
| `php: command not found` | Install PHP 8.1+ and ensure it's on your `$PATH` |
| `SQLiteException: unable to open database` | Make sure the `data/` directory exists and is writable |
| Port already in use | Kill the old process or run `./run.sh <different-port>` |

## License

Valoric — internal tool. All rights reserved.
