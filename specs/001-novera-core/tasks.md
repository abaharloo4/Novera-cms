# TASKS-001: Novera Core Implementation Tasks

Execute in dependency order. Every commit MUST reference its Task ID (`T01`..`T24`).

## Phase A: Foundation, Auth & Localization
- [ ] **T01**: Initialize Laravel (PHP 8.2/8.3) + Filament + Pest + PHPStan + Pint; configure Modular Monolith directory structure and Architecture Test harness *(needs full module coverage review)*.
- [x] **T02**: Implement Core Module Manager (Manifest, dependency DAG validation, cycle rejection) and Event/Hook Bus with error isolation.
- [x] **T03**: Implement strict dual Auth guards: Staff (`users` + Filament + RBAC) and Frontend Members (`members` + Sanctum) *(TOTP 2FA & Sudo Mode UI follow in Security/Admin step)*.
- [x] **T04**: Implement Typed Scoped Settings (encrypted secrets + masked audit) and Append-only Audit Log.
- [x] **T05**: Implement Core Financial & Reliability primitives: `Money` Value Object (`BIGINT` Rial), `Outbox` table/dispatcher, and `Idempotency-Key` store.
- [x] **T06**: Implement Iran Localization module: `Jalali` service, `PersianNormalizer`, Iranian validators (mobile/national ID/postal/Sheba) *(Provinces/Cities & Holidays seeders + Filament Date Picker follow in UI/Seed step)*.
- [x] **T07**: Implement Multilingual Engine (`fa` RTL default + `en` LTR), locale middleware, URL prefix routing, and `hreflang` helpers.

## Phase B: CPT Engine, Content, Media & SEO
- [x] **T08**: Implement Custom Post Type (CPT) & Custom Taxonomy registry + DB schema (`post_types`, `taxonomies`, `entries`, `entry_translations`, `terms`) *(Filament CRUD resources follow in Admin UI step)*.
- [ ] **T09**: Implement Custom Fields Engine (`field_groups`, `field_definitions`, JSON storage + `entry_meta_index` for filterable fields, validation & Persian normalization) *(Admin UI for field groups missing)*.
- [ ] **T10**: Seed built-in `page` and `post` types; implement Draft/Scheduled/Published workflow, Cron auto-publisher (`publishDueScheduled`) **wiring in console.php**, and Content Revisions + Restore *(console.php currently only has `inspire`; no schedule:run commands)*.
- [x] **T11**: Implement Hierarchical per-locale Menus (`menus`, `menu_items`, `Menu`, `MenuItem`).
- [x] **T12**: Implement Media Library: folders, metadata, strict MIME/polyglot/SVG upload sanitizer (`MediaSecurityGuard`), and usage-tracking delete protection (`MediaManager`).
- [x] **T13**: Implement SEO & Unified Redirects (`seo_metadata`, `redirects`, `not_found_logs`, `RedirectManager` with loop detection & hit counter).
- [x] **T14**: Implement `SearchProviderInterface` contract and portable `DatabaseSearchProvider` (Persian-normalized index, weighted search, autocomplete).

## Phase C: Theme Engine & Plugin SDK
- [x] **T15**: Implement Hybrid Blade+JSON Theme Engine: `TokenResolver`, `TemplateResolver` (D-02 resolution chain), DB-free `PageViewModel`, and `themes`/`theme_tokens` schema.
- [ ] **T16**: Ship Default Persian Theme (`extensions/themes/novera-default/`) with Light/Dark `tokens.json`, RTL Logical Properties, and zero external CDN requests *(currently only `app.blade.php`; missing full theme views, child theme, local font)*.
- [x] **T17**: Implement Plugin Manager & Capability Registry (`PluginManifest`, lifecycle, dependency & `ionCube Loader` check, hook/error circuit-breaker auto-disable).
- [x] **T18**: Implement Core Extension Registries (`ExtensionRegistry` covering blocks, templates, datasources, routes, providers, admin_nav, editor_bundles) and untrusted `LicenseClient` token cache.

## Phase D: API, Security & cPanel Ops
- [ ] **T19**: Implement `/api/v1` foundations (`ProblemDetails` RFC 7807, `SsrfGuard`, `WebhookSigner` HMAC-SHA256 + replay protection, `WebhookManager` over Outbox) *(no `routes/api.php` or API controllers exist yet)*.
- [x] **T20**: Implement Security Hardening (`SecurityHeadersMiddleware` per-surface CSP, global SSRF guard, and One-Click `EmergencyMode` revoking tokens & sessions).
- [ ] **T21**: Implement cPanel `InstallerGuard` (requirements check + permanent `installation_state` lock) and dual webroot (`deploy/cpanel/index.php` + hardened `.htaccess`) *(Installer UI/CLI missing; only guard exists)*.
- [ ] **T22**: Implement Backup/Migration portability contract (verified zero `ENUM`/vendor SQL across all 15 migrations) *(no Backup/Restore implementation yet)*.
- [ ] **T23**: Implement `HealthChecker` (DB, PHP/extensions, writable storage, installer lock, production debug posture) *(no scheduler/wiring in console.php yet)*.
- [ ] **T24**: Configure GitHub Actions CI matrix (`.github/workflows/ci.yml`: PHP 8.3/8.4, MySQL 8.0 + PostgreSQL 14, Pint, Larastan Level 6, Pest) *(only core has ci.yml; cloud/builder-pro/commerce missing)*.
