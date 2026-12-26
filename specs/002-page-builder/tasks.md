# TASKS-002: Novera Page Builder Implementation Tasks

Execute in dependency order after Project 1 (`Novera Core`) reaches `Converged`.

## Phase A: Backend Document Engine & Compiler
- [x] **T01**: Create `app/PageBuilder/` module, migrations (`builder_documents`, `builder_revisions`, `builder_compiled`, `builder_components`), and `schema_version: 1` JSON validator (depth ≤ 12, nodes ≤ 5,000, size ≤ 2MB).
- [x] **T02**: Implement `BlockRegistry`, `BlockDefinition` contract, Control Schema types, and automatic Block Schema Version Migrator.
- [x] **T03**: Implement server-side HTML/URL/CSS Sanitizer (allowlist-based) and `builder.raw_code` safety foundation.
- [x] **T04**: Implement `CompilerService`: static HTML + scoped Logical-Properties Critical CSS generator, `$token` resolver, and Dynamic Fragment Slot marker emitter.
- [x] **T05**: Implement `DocumentService` draft isolation and per-locale compiled storage (`builder_compiled`).
- [x] **T06**: Implement `DocumentService` create/autosave/publish lifecycle and Blade editor host view (`resources/views/builder/editor.blade.php`).

## Phase B: Base Free Blocks (Server + Schema)
- [x] **T07**: Implement Layout nodes (`section`, `container` with Grid/Flex responsive controls) and Base Text/Media blocks (`heading`, `rich_text`, `image`, `button`).
- [x] **T08**: Implement Structural Free blocks (`divider`, `spacer`, `safe_html`) with safe missing-plugin Placeholder rendering.

## Phase C: React + TypeScript Editor SPA & Runtime Plugin Host
- [x] **T09**: Scaffold React 19 + TypeScript 7 + Vite 8 Editor SPA (`resources/builder/`), pre-compiled to `public/build/`, mounted in Laravel Blade shell.
- [x] **T10**: Implement Zustand document store + Command-Pattern Undo/Redo stack (120 steps) + dirty state.
- [x] **T11**: Implement isolated `iframe` Canvas + typed `postMessage` bridge (`NOVERA_SELECT_NODE`) + responsive Desktop/Tablet/Mobile & RTL/LTR switcher.
- [x] **T12**: Build Schema-Driven Inspector UI with Simple/Advanced toggle.
- [x] **T13**: Build searchable Block Library and Per-Block Error Boundaries (`ErrorBoundary.tsx`).
- [x] **T14**: Build Draft vs. Published isolation and Publish action hook.
- [x] **T15**: Implement **Runtime JS Plugin Host** (`window.__NOVERA_BUILDER__` UI Extension Slots + custom block renderer registration).

## Phase D: Verification & Performance
- [x] **T16**: Write Vitest unit suite (100-step Undo/Redo, Plugin Host) and Pest security/compiler/performance tests (XSS, 500-node < 2s compile).
