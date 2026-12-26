# CHECKLIST-002: Novera Page Builder Acceptance Gates

All items MUST be verified green before Project 2 is marked `Converged`.

## Document Model & Layout
- [ ] `schema_version: 1` includes `bindings` and `conditions` slots without breaking Free editing.
- [ ] Grid/Flex layouts reflow cleanly across Desktop, Tablet, and Mobile in both `fa` (RTL) and `en` (LTR).
- [ ] Upgrading a block schema version migrates old JSON documents cleanly without data loss.
- [ ] Deactivating a plugin renders its blocks as safe Placeholders rather than throwing 500 errors.

## Editor UX & Performance
- [ ] Canvas runs inside an isolated `iframe` with zero CSS/JS leakage from the admin shell.
- [ ] 50 consecutive Undo/Redo actions restore the exact initial document state.
- [ ] Closing the browser mid-edit recovers the last debounced Autosave (≤ 10s lag) without altering the live Published page.
- [ ] Drag/drop on a 500-node document stays < 100ms; Publish compile completes in < 2s.
- [ ] Crashing a single block component triggers its Error Boundary without losing the unsaved draft.

## Runtime Plugin Host (Pro Readiness)
- [ ] A test plugin ships a pre-compiled `editor.js` bundle that mounts a custom Inspector addon and a custom Block without rebuilding `Novera Core` or running Node.js on the server.

## Security & Quality
- [ ] XSS payloads (`<img src=x onerror=...>`, `javascript:` links, malicious SVG) are stripped server-side on save and publish.
- [ ] Users without `builder.raw_code` cannot inject raw HTML/JS even via direct API calls.
- [ ] Compiled pages serve static HTML + scoped Critical CSS with zero raw JSON parsing on the frontend.
- [ ] Persian typography obeys zero `letter-spacing`, proper line-height (≥ 1.6), and CSS Logical Properties.
