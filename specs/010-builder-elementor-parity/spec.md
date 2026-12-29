# SPEC-010: Novera Page Builder Elementor Parity (Free + Pro)

**Status:** Phase 1 Active (Core Engine v2)  
**Target Repos:** `novera-core` (Free) & `novera-builder-pro` (Pro)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)  
**Design Direction:** [DESIGN.md](file:///c:/Amir/work/projects/novera-cms/DESIGN.md)

## 1. Goal
Upgrade the existing `novera-core` and `novera-builder-pro` Page Builder into a complete Elementor / Elementor Pro parity architecture, executed phase by phase using Spec Kit and strict Red → Green TDD.

## 2. Phase 1 Functional Requirements (`FR-PB-V2`)
- **FR-PB-V2-01 [M]** **Automatic Schema Migration (`v1 → v2`)**: `DocumentMigrator` upgrades `schema_version: 1` documents cleanly to `schema_version: 2`, preserving all nodes, settings, styles, bindings, conditions, and children while initializing defaults (`label`, `locked`, `hidden`, `visibility`, `motion`, `meta`). Existing `v2` documents pass through idempotently.
- **FR-PB-V2-02 [M]** **Full Logical Style Engine (`StyleCompiler`)**:
  - **Layout**: `display`, `flex_direction`, `flex_wrap`, `justify_content`, `align_items`, `align_content`, `align_self`, `flex_grow`, `flex_shrink`, `order`, `grid_template_columns`, `grid_template_rows`, `grid_column`, `grid_row`, `gap`, `row_gap`, `column_gap`, `inline_size`, `max_inline_size`, `min_block_size`, `overflow`.
  - **Spacing (4-sided logical)**: `padding_block_start`, `padding_block_end`, `padding_inline_start`, `padding_inline_end`, `margin_block_start`, `margin_block_end`, `margin_inline_start`, `margin_inline_end`, plus legacy shorthand (`padding`, `padding_block`, `padding_inline`, `margin_block`).
  - **Typography**: `font_family` (allowlisted families only), `font_size`, `font_weight`, `line_height`, `text_align`, `text_decoration`. **Persian integrity invariant**: `letter_spacing` is stripped/blocked so Persian script never breaks contextual joins.
  - **Background, Border & Effects**: `background`, `background_image` (sanitized URL), `background_gradient` (sanitized gradient), `background_size`, `background_position`, `background_repeat`, `border_width`, `border_style`, `border_color`, `border_radius` (scalar or 4-corner), `box_shadow`, `opacity`, `transition`, `transform`, `z_index`, `position` (allowlisted: `static`, `relative`, `sticky` only; no arbitrary `absolute`/`fixed` canvas breakage).
  - **Pseudo States**: `hover`, `active`, `focus` (`:focus-visible`).
  - **Responsive Inheritance**: `desktop`, `tablet` (`@media (max-width: 1024px)`), `mobile` (`@media (max-width: 767px)`).
  - **Visibility**: `visibility: { desktop, tablet, mobile }` emits clean utility rules (`.nb-hide-desktop`, `.nb-hide-tablet`, `.nb-hide-mobile`) inside appropriate media queries.
- **FR-PB-V2-03 [M]** **Scoped Custom CSS**: When `meta.custom_css` is provided and caller explicitly enables custom CSS compilation, `selector` is rewritten to `.nb-n-{id}` and sanitized against dangerous constructs (`@import`, `expression(`, `javascript:`, `vbscript:`, `<script`, `</style`).
- **FR-PB-V2-04 [M]** **Validator Compatibility & Safety**: `DocumentSchemaValidator` accepts both `schema_version: 1` (auto-migrated via `DocumentMigrator`) and `schema_version: 2`, preserves max depth (12), max nodes (5000), max bytes (2MB), sanitizes `meta.custom_classes` (safe CSS identifiers only) and `meta.custom_css_id`.
- **FR-PB-V2-05 [M]** **Backwards Compatibility**: Existing `novera-core` tests and `BuilderDocument` `v1` records continue working without manual DB edits.
