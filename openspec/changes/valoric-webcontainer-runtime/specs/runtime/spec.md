# WebContainer Runtime Spec

## ADDED Requirements

### WebContainer Preview

**Requirement:** The editor SHALL offer a "Live Preview" mode using WebContainers.

*GIVEN* a generated site
*WHEN* the user clicks "Live Preview"
*THEN* a WebContainer instance SHALL boot in the preview pane
*AND* the generated files SHALL be written to the WebContainer filesystem
*AND* a static server SHALL serve the site
*AND* the user SHALL see a live, interactive version of their site

**Requirement:** Live Preview SHALL load within 5 seconds on a typical connection.

*GIVEN* a standard generated site (HTML + CSS + JS, <50KB total)
*WHEN* booting WebContainer + serving
*THEN* the preview SHALL be interactive within 5 seconds of clicking "Live Preview"

**Requirement:** WebContainer SHALL degrade gracefully on failure.

*GIVEN* the WebContainer API is unavailable, auth fails, or boot exceeds 10 seconds
*WHEN* the user clicks "Live Preview"
*THEN* the system SHALL fall back to static iframe preview
*AND* a subtle indicator SHALL show "Static preview (live preview unavailable)"
*AND* no error SHALL block the user from continuing to edit

### File Output Format

**Requirement:** The `generate` endpoint SHALL return a file manifest in addition to HTML.

*GIVEN* a generate request
*WHEN* the site is generated
*THEN* the response SHALL include:
- `html`: the complete HTML string (existing)
- `files`: a map of `{ "index.html": "...", "style.css": "..." }` (new)
- `params`: the generation params (existing)

**Requirement:** The file manifest SHALL include a minimal `package.json` for WebContainer compatibility.

*GIVEN* the files object
*WHEN* exported or sent to WebContainer
*THEN* a `package.json` SHALL be included with:
```json
{
  "name": "{business-name-slug}",
  "version": "1.0.0",
  "scripts": { "start": "npx serve -l 3000" },
  "dependencies": { "serve": "^14.0.0" }
}
```

### Client-Side Integration

**Requirement:** WebContainer API SHALL be loaded and initialized on app startup.

*GIVEN* the Valoric editor page
*WHEN* the page loads
*THEN* the WebContainer API script SHALL load from `https://unpkg.com/@webcontainer/api@latest/dist/api.min.js`
*AND* `auth.init()` SHALL be called with the configured client ID
*AND* initialization SHALL not block the rest of the app from loading

**Requirement:** WebContainer instances SHALL be disposed when the user navigates away.

*GIVEN* an active WebContainer preview
*WHEN* the user closes the preview or navigates to another view
*THEN* the WebContainer instance SHALL be torn down
*AND* memory SHALL be freed

### Export

**Requirement:** Exported .zip SHALL be WebContainer-importable.

*GIVEN* a generated site
*WHEN* the user exports
*THEN* the .zip SHALL contain:
- `index.html`
- `style.css`
- `package.json` (with serve script)
- `README.md` (with run instructions: `npm install && npm start`)

**Requirement:** Exported sites SHALL also work as static files without WebContainer.

*GIVEN* an exported .zip
*WHEN* the user opens `index.html` directly in a browser
*THEN* the site SHALL render (with CDN dependencies loading from network)
