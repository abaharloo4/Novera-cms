# PLAN-001: Novera Core Technical Blueprint

**Spec:** [spec.md](file:///c:/Amir/work/projects/novera-cms/specs/001-novera-core/spec.md)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Stack & Directory Architecture

- **Framework**: Laravel (latest stable supporting PHP 8.2/8.3, pinned during `T01` init) + Filament (Admin CRUD) + Alpine.js (lightweight frontend interactivity).
- **Modular Monolith Layout**:
  ```text
  app/
  ├── Core/               # Modules, RBAC, Settings, Audit, Money, Outbox, Idempotency, Hooks
  ├── Localization/       # Jalali, PersianNormalizer, Validators, Provinces/Cities, LocaleRouter
  ├── Content/            # CPT Engine, Custom Fields, Pages, Posts, Comments, Menus, Revisions
  ├── Media/              # Media Library, Sanitizer, WebP/Thumbnails, Usage Tracking
  ├── SeoSearch/          # Meta, Sitemap, Schema.org, Redirects, SearchProvider + DB Provider
  ├── Themes/             # ThemeManager, TokenResolver, ChildTheme, Customizer, ViewModels
  ├── Plugins/            # PluginManager, CapabilityRegistry, HookBus, Untrusted LicenseClient
  ├── Api/                # /api/v1 controllers, Sanctum, RFC7807, Webhooks, OpenAPI
  ├── Ops/                # Installer, Updater, Backup/Restore, HealthCheck, SecurityAudit
  extensions/
  ├── themes/             # Installed themes (default Persian theme bundled)
  └── plugins/            # Installed plugins (free & ionCube commercial)
  ```
- **Layering Rule**: Every module exposes `Contracts/`, `Actions/`, `Domain/`, `Models/` (persistence only), `Events/`, `Policies/`, and `Filament/` (optional admin resources). Architecture Tests enforce zero cross-module Model imports (modules call Contracts/Actions only).

---

## 2. Database Schema Overview (Portable MySQL 8+ / MariaDB / PostgreSQL 14+)

No `ENUM` columns; all statuses are `varchar(32)` with PHP Enum casting and validation.

- **Core & Auth**: `users` (staff), `members` (frontend users), `roles`, `permissions`, `role_permissions`, `user_roles`, `settings`, `modules`, `audit_logs`, `system_logs`, `outbox_messages`, `idempotency_keys`, `two_factor_secrets`, `security_events`.
- **Localization**: `locales`, `provinces`, `cities`, `holidays`, `business_hours`.
- **CPT & Content**: `post_types`, `taxonomies`, `field_groups`, `field_definitions`, `entries` (unified storage for pages, posts, and CPTs with `post_type_id`, `status`, `author_id`, `published_at`), `entry_translations` (`entry_id`, `locale`, `title`, `slug`, `excerpt`, `content_json`, `custom_fields_json`), `entry_meta_index` (indexed key/value for filterable custom fields), `entry_revisions`, `terms`, `term_translations`, `entry_terms`, `comments`, `menus`, `menu_items`.
- **Media**: `media_folders`, `media_files`, `media_usages`.
- **SEO & Search**: `seo_metadata`, `redirects`, `not_found_logs`, `search_index`.
- **Themes & Plugins**: `themes`, `theme_tokens`, `theme_fonts`, `plugins`, `plugin_settings`, `plugin_migrations`, `plugin_errors`, `license_tokens_cache`.
- **API & Ops**: `api_request_logs`, `webhook_endpoints`, `webhook_deliveries`, `backups`, `backup_schedules`, `scheduler_heartbeats`, `installation_state`.

---

## 3. cPanel Dual-Webroot Strategy

Release ZIP structure supports both VPS (`public/` webroot) and cPanel (`public_html/` locked webroot):
1. Root `index.php` shim checks whether request enters via `public/index.php` or root `public_html/index.php` and boots Laravel cleanly.
2. Root `.htaccess` blocks direct HTTP access to `.env*`, `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`, `extensions/*/src/`, `composer.*`, and `.git/`.
3. Web Installer verifies `.htaccess` protection via an internal self-check and displays a clear Health Warning if Core lives under `public_html/`, plus an optional guided move-above-webroot flow.
4. All Composer packages (`vendor/`) and compiled Filament/Theme/Builder assets (`public/build/`) are pre-packaged in the release ZIP via GitHub Actions CI.

---

## 4. Key Contracts & Extension Points (Commerce-Ready from Day 1)

Core registers these interfaces in `app/Plugins/Registries/`:
- `BlockRegistry` & `TemplateTypeRegistry` (consumed by Project 2 Page Builder & Project 4 Builder Pro/Commerce).
- `DataSourceRegistry` (exposes safe whitelisted fields from Core entries, CPTs, site settings, and plugin models).
- `RouteResolverRegistry` (allows `Novera Commerce` to own `/product/{slug}`, `/cart`, `/checkout` without Core knowing about commerce).
- `ProviderRegistry` (typed slots for `PdfRenderer`, `MapProvider`, `SearchProvider`, `SmsProvider`, `PaymentGateway`, `ShippingProvider`, `TaxAuthorityProvider`).
- `AdminNavRegistry` & `SettingsRegistry` & `ApiScopeRegistry` & `WebhookEventRegistry`.

---

## 5. Testing Strategy (Pest)
- **Architecture Tests**: No cyclic module deps; Eloquent models not used directly in Blade/Themes; no `float` in `Money`; every mutating API route has permission + rate limit.
- **Database Matrix CI**: Full Feature & Integration suite runs on both MySQL 8.0 and PostgreSQL 14.
- **Security Suite**: Automated XSS (RichText/SVG), CSRF, SSRF (Webhook/URL fetch to `127.0.0.1`/private IPs), Open Redirect, Path Traversal, Polyglot upload rejection, Sudo Mode enforcement.
- **cPanel Smoke Test**: Fresh install via Web Installer + Cron-only queue execution (`schedule:run` without Supervisor) + Backup & Restore onto clean DB.
