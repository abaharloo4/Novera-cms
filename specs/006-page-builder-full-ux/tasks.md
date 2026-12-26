# PLAN & TASKS — 006: Page Builder Full UX

## Tasks (`006`)
- [x] **T01**: Expand `window.__NOVERA_BUILDER__` + expose `window.__NOVERA_REACT__` / `window.__NOVERA_REACT_DOM__` + `novera:builder-ready` event in `novera-core`.
- [x] **T02**: Add session-auth `/admin/builder/media` (list + upload) endpoints in `PageBuilderController` and build Media Picker modal in `EditorApp`.
- [x] **T03**: Implement Drag & Drop (Library → Canvas & Layers reorder) and Inline text editing inside the `iframe` bridged to Undo/Redo.
- [x] **T04**: Implement Responsive (`desktop`/`tablet`/`mobile`) & State (`normal`/`hover`) Style Inspector + Global Design Tokens drawer.
- [x] **T05**: Implement remaining Free blocks (`video`, `icon`, `icon_list`, `gallery`, `accordion`, `tabs`, `map`, `trust_badges`) in `BlockRegistry` + Canvas + Compiler.
- [x] **T06**: Set up Vite library build in `novera-builder-pro` externalizing React to `window.__NOVERA_REACT__` and build real Pro UI (`DynamicTagPicker`, `ConditionsBuilder`, `ThemeBuilderPanel`, `ClientSafeToggle`, Pro Blocks).
- [x] **T07**: Wire `SlotHydrator` (`builder.render.slots`) in `novera-core` + `novera-builder-pro` so Pro dynamic blocks, `$bind`, conditions, and Theme Builder layouts render live on Storefront.
- [x] **T08**: Run Vitest, TypeScript, Pest, PHPStan L6, Pint, and Vite production builds across both repos.
