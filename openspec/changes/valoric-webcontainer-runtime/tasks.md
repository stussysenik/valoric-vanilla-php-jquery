## WebContainer Runtime — Implementation Tasks

### 1. File Output Format

- [ ] 1.1 Modify `SiteGenerator::render()` to also return a `files` array (index.html, style.css)
- [ ] 1.2 Extract inline CSS from the generated HTML into a separate `style.css` key in the files map
- [ ] 1.3 Add `package.json` generation to `SiteGenerator` (business name as package name, serve script)
- [ ] 1.4 Update `api.php` `handleGenerate` to include `files` in the JSON response
- [ ] 1.5 Write tests: files array is valid, package.json is valid JSON, HTML is extractable

### 2. WebContainer Bootstrap

- [ ] 2.1 Add WebContainer API script to `public/index.php`: `<script src="https://unpkg.com/@webcontainer/api@latest/dist/api.min.js"></script>`
- [ ] 2.2 Create `public/assets/webcontainer.js`: `auth.init()`, `bootPreview(files)`, `teardownPreview()`
- [ ] 2.3 `bootPreview` creates a WebContainer instance, writes files to filesystem, runs `npx serve -l 3000`
- [ ] 2.4 `bootPreview` returns the URL of the running server
- [ ] 2.5 Handle auth errors, timeout errors, network errors gracefully
- [ ] 2.6 Write tests: mock WebContainer API, verify boot sequence, verify error handling

### 3. Preview Pane UI

- [ ] 3.1 Add "Live Preview" button next to existing "Preview" button in editor
- [ ] 3.2 Live Preview boots WebContainer, shows running site in an iframe pointed at the container URL
- [ ] 3.3 Static Preview (existing) shows raw HTML in an iframe
- [ ] 3.4 Loading state while WebContainer boots (spinner + "Starting preview...")
- [ ] 3.5 Error state with fallback: "Live preview unavailable — showing static preview"
- [ ] 3.6 Preview pane shows URL bar with the preview URL (editable for WebContainer mode)
- [ ] 3.7 Tear down WebContainer instance when preview is closed or user navigates away

### 4. Export Upgrade

- [ ] 4.1 Modify `src/Exporter.php` to include `package.json` and `README.md` in the .zip
- [ ] 4.2 `package.json` uses business name (slugified) as package name
- [ ] 4.3 `README.md` includes: project name, run instructions (`npm install && npm start`), deploy instructions
- [ ] 4.4 Write tests: exported .zip contains all required files, package.json is valid

### 5. Integration & QA

- [ ] 5.1 Full flow: generate → live preview → interact with site → export → import export into fresh WebContainer → works
- [ ] 5.2 Test fallback: disable network, verify static preview still works
- [ ] 5.3 Test on Chrome, Firefox, Safari (WebContainer compatibility)
- [ ] 5.4 Performance: measure WebContainer boot time, ensure <5s for typical site
- [ ] 5.5 Lint pass on new JS code
- [ ] 5.6 All existing tests still pass
