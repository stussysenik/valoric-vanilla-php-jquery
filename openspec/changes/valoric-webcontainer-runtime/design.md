## Context

Current preview is a static HTML render in an iframe. The user sees what the site looks like, but can't interact with it. Buttons don't click. Forms don't submit. It's a picture, not a product.

WebContainers (from StackBlitz) run a full Node.js environment in the browser via WebAssembly. We can use this to serve generated sites as live, interactive previews — no server needed.

**Constraints:**
- Must work in the existing PHP + jQuery stack (no framework migration)
- WebContainer API requires authentication (client ID)
- Generated sites are static HTML/CSS/JS (no backend logic needed for v1)
- Preview must load in under 5 seconds on average connection
- Must degrade gracefully if WebContainer API is unavailable

**Stakeholders:**
- End users (who want to see their site work before paying)
- Agency operators (who want to demo live sites to clients)

## Goals / Non-Goals

**Goals:**
- Generated sites render as live, interactive previews in the editor
- User can click buttons, fill forms, navigate — the site actually works
- Preview loads in <5 seconds
- No server infrastructure for preview (runs entirely in browser)
- Export includes everything needed to deploy anywhere

**Non-Goals:**
- Full WebContainer IDE (no file editing inside the container)
- Server-side rendering or SSR
- Multi-page routing inside preview
- Real backend/database for generated sites
- The full Elixir/OTP agent runtime (that's the B2B product)

## Decisions

### 1. WebContainer for preview only (not generation)
**Decision:** PHP still generates the files. WebContainer only serves them for preview. Generation logic stays server-side.

**Rationale:** WebContainers are for running code, not generating it. Generation needs the Grammar + LayoutEngine which are PHP. WebContainer is the preview substrate.

**Alternative rejected:** Generate inside WebContainer — would require porting the entire PHP generator to JS.

### 2. Static file server inside WebContainer
**Decision:** WebContainer runs a simple `npx serve` or custom static file server. Generated HTML/CSS/JS files are loaded into the container's filesystem.

**Rationale:** Generated sites are static. No Node.js app logic needed. A static file server is the simplest thing that works.

**Alternative rejected:** Full Next.js/Remix server — overkill for static sites.

### 3. Graceful degradation
**Decision:** If WebContainer fails to load (API down, network slow, auth expired), fall back to static iframe preview (current behavior).

**Rationale:** Preview must always work. WebContainer is an enhancement, not a requirement.

**Alternative rejected:** Hard dependency on WebContainer — too risky for a paid product.

### 4. WebContainer auth via client ID
**Decision:** Use the WebContainer API with a client ID (already obtained: `wc_api_senik456_82fe3d3206ced699849a6175aadd5ce`). Auth is client-side only.

**Rationale:** WebContainer API requires auth for production use. Client ID is safe to embed in frontend code (it's scoped to domain).

**Alternative rejected:** Server-side WebContainer proxy — adds latency, complexity.

### 5. Export as WebContainer-ready package
**Decision:** The .zip export includes a `package.json` with a `serve` script, making it WebContainer-importable AND statically deployable.

**Rationale:** One export works everywhere. Drop it in a WebContainer, deploy to Netlify, or open locally.

## Risks / Trade-offs

- **[WebContainer API reliability]** → Mitigation: graceful degradation to iframe preview
- **[Load time]** → Mitigation: lazy-load WebContainer only when user clicks "Live Preview"
- **[Auth token expiration]** → Mitigation: clear error message, fallback to iframe
- **[Cost at scale]** → Mitigation: WebContainer API has free tier; monitor usage
- **[Browser compatibility]** → Mitigation: requires modern browser (Chrome/Firefox/Safari latest)

## Migration Plan

1. Add WebContainer script + auth to `index.php`
2. Create preview component in `app.js` that boots a WebContainer instance
3. On "Live Preview" click: generate site → write files to WebContainer filesystem → serve → display
4. If WebContainer fails: show iframe with raw HTML (current behavior)
5. Export includes `package.json` for WebContainer compatibility

Rollback: Remove WebContainer script tag. Everything falls back to current iframe behavior.
