# SPEC-005: Novera Core — Complete Admin UI, Storefront CMS & Plugin Bootstrapping

**Status:** Ready for Implementation  
**Target Repo:** `novera-core`  
**Depends On:** `001-novera-core`  
**Design Doc:** [2026-12-09-novera-full-frontend-backend-design.md](file:///c:/Amir/work/projects/novera-cms/docs/superpowers/specs/2026-12-09-novera-full-frontend-backend-design.md)

---

## 1. Purpose
Complete the full **Backend + Frontend** experience of `novera-core` as a standalone, production-grade Persian/English CMS: full Filament 5 Admin panel, complete Blade + `@alpinejs/csp` + Tailwind 4 Storefront CMS, and real ZIP plugin bootstrapping + `novera-cloud` license activation from the panel.

---

## 2. Functional Requirements

### 2.1 Plugin Bootstrapping & Live Licensing (`FR-COR-PLG`)
- **FR-005-01 [M]** `PluginBootstrapper`: on app boot, discovers active plugins in `plugins` table, registers their PSR-4 autoloading and `ServiceProvider`s from `extensions/plugins/{slug}/plugin.json`.
- **FR-005-02 [M]** Asset Publishing: on plugin activation, copies `extensions/plugins/{slug}/public/*` to `public/plugins/{slug}/` so `editor.js` and plugin CSS/images serve cleanly on cPanel `public/` and `public_html/`.
- **FR-005-03 [M]** `PluginResource` (Filament 5): upload plugin ZIP, inspect capabilities/ionCube/signature warnings, activate/deactivate/uninstall, and enter license key calling `novera-cloud` `/api/v1/cloud/licenses/activate` (caching token per entitled `product_id` in `license_tokens_cache`).

### 2.2 Complete Filament 5 Admin Panel (`FR-COR-ADM`)
- **FR-005-04 [M]** `EntryResource`: unified/per-CPT CRUD with `fa` (RTL) / `en` (LTR) translation tabs, dynamic Custom Fields inputs rendered from `FieldGroup`/`FieldDefinition`, status (`draft`, `scheduled`, `published`, `archived`), Jalali publish date, Revisions restore action, and "Edit in Page Builder" button.
- **FR-005-05 [M]** `FieldGroupResource` & `TaxonomyResource`: visual builder for Custom Field groups/definitions and hierarchical/flat taxonomies & terms.
- **FR-005-06 [M]** `MediaResource`: drag-drop upload (via `MediaManager` security guard), folder filter, alt/title editing, usage count badge, safe delete warning.
- **FR-005-07 [M]** `MenuResource`: create menus per location (`header`, `footer`) and locale (`fa`, `en`) with nested items and sort order.
- **FR-005-08 [M]** `SettingResource` & `AuditLogResource`: schema-driven site/localization/security settings (masked secrets, Sudo confirmation for critical changes) + read-only Audit Log viewer.

### 2.3 Complete Storefront CMS Frontend (`FR-COR-WEB`)
- **FR-005-09 [M]** Shared Storefront Layout (`novera-default::layouts.app`): renders dynamic Header/Footer menus (`fa`/`en`), language switcher, theme tokens (`light`/`dark`), local `Vazirmatn` font, and `@alpinejs/csp` interactivity (mobile menu drawer, theme toggle, search modal).
- **FR-005-10 [M]** Storefront CMS Pages:
  - Blog & CPT Archives (`/blog`, `/{postType}`) with pagination and taxonomy filter.
  - Single Entry (`/{postType}/{slug}`) rendering compiled Page Builder HTML or sanitized `content_html` + custom fields + moderated comments form.
  - Search Page (`/search`) + JSON autocomplete endpoint backed by `DatabaseSearchProvider`.
- **FR-005-11 [M]** Route Precedence & Slot Hydration: `Route::fallback()` resolves `BuilderDocument` → `Entry` → `Taxonomy` *after* plugin routes; `SlotHydrator` runs `HookBus` filters (`builder.render.slots`, `builder.render.layout`) before rendering.
