# PLAN-002: Novera Page Builder Technical Blueprint

**Spec:** [spec.md](file:///c:/Amir/work/projects/novera-cms/specs/002-page-builder/spec.md)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Architecture Overview

```text
Admin Browser Tab (React + TypeScript Vite SPA — pre-compiled in public/build/builder/)
├── Shell UI: Topbar, Block Library, Inspector (Schema-driven + Plugin Slots), Layers Tree, Token Panel
├── State Store (Zustand / Immer + Command-Pattern Undo/Redo Stack)
├── Runtime JS Plugin Host (window.NoveraBuilderSDK: registers plugin ESM/IIFE bundles & UI slots)
└── Isolated <iframe> Canvas (loads active Theme CSS + Tokens + Preview Render API)
      ▲  Typed postMessage Bridge (SELECT_NODE, PATCH_NODE, DROP_BLOCK, VIEWPORT_CHANGE, INLINE_EDIT)
      ▼
Laravel Backend (app/PageBuilder/)
├── DocumentService (Draft Autosave, Schema Validation, Revisioning, Publish)
├── CompilerService (AST → Sanitized Static HTML + Scoped Atomic/Critical CSS + Dynamic Slot Markers)
├── RuntimeRenderer (Serves compiled HTML + hydrates Dynamic Fragment slots per locale/context)
└── BlockRegistry & ControlSchemaRegistry (Core Free blocks + Plugin-registered blocks)
```

---

## 2. Database Schema (Portable MySQL 8+ / PostgreSQL 14+)

- `builder_documents`: `id`, `documentable_type`, `documentable_id` (nullable for standalone templates/popups), `doc_type` (`page`, `landing`, `system`, `template`, `global_section`, `component`, `popup`, `form`, `email`), `locale`, `schema_version`, `active_revision_id`, `published_revision_id`, `status`, timestamps.
- `builder_revisions`: `id`, `document_id`, `version`, `json_payload` (`longText`), `author_id`, `label`, `is_autosave`, `created_at`.
- `builder_compiled`: `id`, `document_id`, `locale`, `compiled_html` (`longText`), `compiled_css` (`longText`), `dynamic_slots_json`, `content_hash`, `compiled_at`.
- `builder_components`: `id`, `slug`, `title`, `locale`, `json_payload`, `usage_count`, timestamps (used by Global Widgets/Components).

---

## 3. Runtime JS Plugin Host (Zero-Node cPanel Extensibility)

To allow `Novera Builder Pro` and `Novera Commerce` to ship rich editor UIs without exposing Pro code in `Novera Core`:
1. `Novera Core` builds its Editor SPA exposing `React`, `ReactDOM`, and `NoveraBuilderSDK` (state selectors, dispatchers, Inspector control primitives, UI slot registration API, toast/modal helpers) on `window.__NOVERA_BUILDER__`.
2. Commercial plugins compile their editor extensions independently with Vite (`library` mode, externalizing `react` & `react-dom` to `window.__NOVERA_BUILDER__`) into `extensions/plugins/<plugin>/public/editor.js`.
3. When the Editor boots, Laravel injects only authorized, active plugin `editor_bundles` (with version hash) into the editor shell.
4. UI Extension Slots exposed in Core:
   - `topbar.actions` (e.g., Pro Template Conditions, Scheduled Publish)
   - `inspector.field.addon` (e.g., Pro Dynamic Tag `$bind` picker on any compatible control)
   - `inspector.tabs` (e.g., Pro Conditions tab, Scoped Custom CSS tab, Motion Effects tab)
   - `sidebar.panels` (e.g., Pro Global Components, Popup Triggers)
   - `blocks.customRenderer` (custom editor-side preview for complex Pro/Commerce widgets)

---

## 4. Compiler & Scoped CSS Pipeline
1. **Validation & Sanitization**: Walk JSON tree → enforce depth/node limits → validate each node's `settings` against its `BlockDefinition` schema (strip unknown keys) → sanitize RichText/SafeHTML/URLs/CSS.
2. **CSS Generation**: Convert responsive `style` objects + `$token` references into scoped CSS rules (`.nb-n-<nodeId>`) using CSS Logical Properties (`padding-inline`, `margin-block`, `inset-inline-start`) and `@media` queries for `tablet`/`mobile`. Never rely on runtime Tailwind scanning.
3. **HTML Generation**: Static blocks render directly to semantic HTML; dynamic blocks emit signed slot markers (`<!-- @novera:slot:<id> -->`) evaluated on request with Fragment Cache.

---

## 5. Testing Strategy
- **Frontend (Vitest + Testing Library)**: Command-pattern Undo/Redo (100 steps exact round-trip), JSON schema migration, `postMessage` bridge contract, RTL Logical Property style generator, Error Boundary isolation.
- **Backend (Pest)**: Compiler determinism, XSS/Sanitizer attack payloads (including `<img onerror>`, `javascript:` URLs, SVG scripts, CSS `@import`), per-locale cache invalidation, depth/size limit rejection, Runtime Plugin bundle manifest loading.
- **Performance Benchmark**: Automated test asserting 500-node compile < 2s.
