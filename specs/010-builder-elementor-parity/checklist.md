# Checklist: SPEC-010 Phase 1 (Core Engine v2)

- [x] `DocumentMigrator` migrates `schema_version: 1` → `2` idempotently without data loss.
- [x] `StyleCompiler` compiles full logical Flexbox/Grid, 4-sided spacing, border, shadow, typography, background, opacity, transition, and pseudo states (`hover`, `active`, `focus`).
- [x] `StyleCompiler` blocks `letter_spacing` to preserve Persian script joins (Constitution #15).
- [x] `StyleCompiler` allowlists `position` to `static`, `relative`, `sticky` (no arbitrary `absolute`/`fixed` canvas breakage).
- [x] `visibility: { desktop, tablet, mobile }` emits scoped responsive hide classes cleanly.
- [x] `meta.custom_css` is ignored unless explicitly enabled, rewrites `selector` to `.nb-n-{id}`, and strips `@import`/`expression`/`javascript:`/`</style`.
- [x] `meta.custom_classes` and `meta.custom_css_id` are sanitized to safe identifiers.
- [x] All existing `PageBuilder` tests remain green (backward compatibility).
- [x] PHPStan passes with zero new errors.
