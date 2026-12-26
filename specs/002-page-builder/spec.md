# SPEC-002: Novera Page Builder (Free Core + Pro Extension Surface)

**Project:** 2 of 4  
**Priority:** MVP (`[M]`)  
**Depends On:** [SPEC-001](file:///c:/Amir/work/projects/novera-cms/specs/001-novera-core/spec.md)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Purpose
Build Novera's flagship visual Page Builder — a fast, Persian RTL-native, Elementor-inspired editor bundled in `Novera Core` (Free tier) with a clean, zero-Node runtime plugin surface so `Novera Builder Pro` and `Novera Commerce` plug in Pro widgets, Theme Builder, Dynamic Content, Popups, and Forms without touching Core code.

---

## 2. Functional Requirements

### 2.1 Document Model (`FR-PB-DOC`)
- **FR-PB-01 [M]** Unified JSON document schema (`schema_version: 1`) with hierarchy **`Document → Section → Container → Block`** (nested containers/blocks up to depth 12).
- **FR-PB-02 [M]** Real **Grid & Flex** layout engine (direction, columns, gap, wrap, align, justify, order). Arbitrary absolute canvas positioning is forbidden; only permitted Sticky/Fixed overlays are allowed.
- **FR-PB-03 [M]** Every Node carries: `id`, `type`, `settings`, `style` (normal/hover/active/focus), `responsive` (`desktop`, `tablet`, `mobile` overrides inheriting desktop→tablet→mobile), `visibility`, `bindings` (reserved slot for Pro), `conditions` (reserved slot for Pro), `children`, and `schema_version`.
- **FR-PB-04 [M]** Style values support Design Token references (`{"$token": "color.primary"}`) synced with Theme Customizer.
- **FR-PB-05 [M]** Automatic Block Schema Version Migrations on load/save, plus safe Placeholder fallback for missing/disabled plugin blocks.

### 2.2 Block Registry, SDK & Base Widgets (`FR-PB-BLK`)
- **FR-PB-10 [M]** Declarative `BlockDefinition` contract: `type` (`namespace.name`), label, category, icon, JSON Settings Schema (auto-generating Inspector controls), server-side validation, PHP/Blade renderer, and optional Runtime JS Editor Component.
- **FR-PB-11 [M]** **Free Base Blocks (in Core)**: Heading, Rich Text (RTL-safe, sanitized), Image (with Media Library + Alt warning), Video (Upload/Aparat/YouTube), Button, Icon, Icon List, Divider, Spacer, Basic Gallery, Accordion, Tabs, Map (Neshan/OSM), Safe HTML (allowlist-sanitized), Trust Badges (Enamad/Samandehi).
- **FR-PB-12 [M]** **Runtime JS Plugin Host (cPanel-compatible)**: Core exposes a shared React + Editor SDK runtime (`window.NoveraBuilderSDK`) and named UI Extension Slots (toolbar, inspector tabs, top-level builder modes, dynamic tag triggers, block customizers) so commercial plugins ship pre-compiled ESM/IIFE bundles loaded at runtime with zero server-side Node.js.

### 2.3 Visual Editor UX (`FR-PB-EDT`)
- **FR-PB-20 [M]** Standalone React + TypeScript (Vite) SPA mounted inside an admin Blade shell, rendering the live page inside an isolated **`iframe` canvas** communicating over a typed `postMessage` bridge.
- **FR-PB-21 [M]** Drag & Drop with valid-parent constraints, inline text/heading/button editing, virtualized Layers tree (rename, reorder, hide, lock), multi-select, copy/paste styles, duplicate.
- **FR-PB-22 [M]** Command-pattern Undo/Redo (inverse patches, ≥ 100 steps), Command Palette, keyboard shortcuts, and Simple vs. Advanced editor mode toggle.
- **FR-PB-23 [M]** Responsive viewport switcher (Desktop/Tablet/Mobile + custom width), RTL/LTR preview toggle matching active locale (`fa`/`en`), and Logical Properties in all layout/spacing controls.
- **FR-PB-24 [M]** Debounced Autosave (separate Draft vs. Published state), Revision history with restore, Error Boundary per block (one broken block never crashes the editor), and Publish Quality Checker (missing Alt, contrast warnings, heading hierarchy, broken links).

### 2.4 Compiler, Rendering & Per-Locale Cache (`FR-PB-RND`)
- **FR-PB-30 [M]** **Publish → Compile**: validates schema, sanitizes all HTML/URLs/CSS, generates a Render Tree + **compiled static HTML + scoped Critical CSS** (only for blocks used on that page), stored per locale (`builder_compiled`). Visitors NEVER parse raw JSON.
- **FR-PB-31 [M]** Dynamic blocks (e.g., Posts/Products/Cart from Pro/Commerce) compile as placeholder slots rendered server-side at request time with context-aware Fragment Cache (vary by locale, auth/group).
- **FR-PB-32 [M]** Automatic cache invalidation on Publish, Token/Theme change, or referenced entity updates.

### 2.5 Security & Governance (`FR-PB-SEC`)
- **FR-PB-40 [M]** Normal editors CANNOT execute arbitrary PHP/JS; Safe HTML uses strict server-side allowlist sanitization (`rel=noopener`, no inline event handlers, safe URL schemes). Raw code requires `builder.raw_code` permission + Sudo Mode + Audit Log.
- **FR-PB-41 [M]** Strict document limits: max depth 12, max 5,000 nodes, max 2 MB JSON payload (configurable), iframe `sandbox` + allowlisted embed domains, and dedicated Page Builder CSP.
- **FR-PB-42 [M]** Hook points for `Builder Pro` Governance: per-block RBAC checks, Locked Regions, and Client-Safe Mode enforced server-side on every save/publish API call.

---

## 3. Non-Functional Requirements
- **NFR-PB-01**: Drag/drop and inspector edits on a 500-node document respond in **< 100ms**.
- **NFR-PB-02**: Compiling a 500-node document on Publish completes in **< 2 seconds** on shared hosting.
- **Novera Core static compiled pages** serve with **zero database queries** when page cache is warm.
- **NFR-PB-03**: Initial Editor SPA load **< 3 seconds** (code-split, lazy-loaded block inspectors).
