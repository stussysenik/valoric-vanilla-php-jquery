## Why

The current product generates static HTML. That's 2015. The frontier is: generated sites run. Buttons work. Forms submit. State persists. Like WebContainers running Node.js in-browser — but for generated sites.

The vision (from `~/Desktop/valoric/SPEC_VALORIC_B2B.md`) is an agentic 24/7 runtime. The PHP builder is one stack. The real product is a substrate where creations are live, not static.

This spec defines the minimum step toward that: make generated sites runnable in-browser using WebContainer technology. Not the full Elixir/OTP supervision tree. Not the IR compiler. Just: the thing you generate actually works when you click "preview."

## What Changes

- **WebContainer integration**: Generated sites run inside an in-browser Node.js sandbox. The preview isn't a static render — it's a live environment.
- **Client-side preview**: The editor's preview pane embeds a WebContainer that serves the generated HTML. User interacts with a real running site, not a screenshot.
- **No server for preview**: The PHP backend generates the files, but the user's browser runs them. Zero hosting cost for previews.
- **Export as WebContainer package**: The .zip export includes a minimal `package.json` + server config so the site can be deployed to any static host OR run in any WebContainer.

## Capabilities

### New Capabilities
- `webcontainer-preview`: Generated sites run live in-browser via WebContainer embed
- `client-side-runtime`: Preview pane shows interactive site, not static HTML
- `webcontainer-export`: Download includes WebContainer-compatible package structure

### Modified Capabilities
- `generate`: Now outputs a site structure (files) not just an HTML string
- `export`: Produces WebContainer-ready .zip with package.json + static files

## Impact

- **Affected code**: `public/assets/app.js` (preview pane), `src/SiteGenerator.php` (output format), `src/Exporter.php`
- **New dependencies**: `@webcontainer/api` (loaded via CDN, not npm — this is the PHP repo)
- **APIs**: `generate` now returns a file manifest (JSON) in addition to HTML
- **Systems**: WebContainer API (external service, requires auth token)
- **Breaking**: `generate` response format changes (additive — HTML still included)
