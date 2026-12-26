# SPEC-001: Novera Core (Open-Source Persian CMS Foundation)

**Project:** 1 of 4  
**Priority:** MVP (`[M]`)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Purpose
Deliver a production-ready, open-source, Persian-first CMS that installs cleanly on Iranian cPanel shared hosting (no Node.js on server), supports multilingual content (`fa` RTL default + `en` LTR), includes a Custom Post Type & Custom Fields engine, a Hybrid Blade+JSON Theme Engine, and a strict Plugin/Capability SDK ready for commercial plugins (`Builder Pro`, `Corporate`, `Portfolio`, `Commerce`).

---

## 2. Functional Requirements

### 2.1 Core Foundation & Auth (`FR-COR`)
- **FR-COR-01 [M]** Internal Module Manager with manifest validation and acyclic dependency checks (enforced by Architecture Tests).
- **FR-COR-02 [M]** Strict user separation: Admin Staff (`users` table, Filament guard, RBAC + optional/enforced TOTP 2FA + Sudo Mode) separated from Frontend Members (`members` table, frontend/API guard, mobile+OTP or password).
- **FR-COR-03 [M]** RBAC with `module.resource.action` permissions, record-level policies, field-level visibility hooks, and non-deletable `Super Admin` role.
- **FR-COR-04 [M]** Typed, scoped Settings (`global`, `module`, `plugin`, `theme`) with JSON Schema auto-generating admin forms and encrypted secrets masked in UI/logs.
- **FR-COR-05 [M]** Append-only `Audit Log` (actor, timestamp, IP, entity, before/after diff) and separate `System Log`.
- **FR-COR-06 [M]** Financial & Reliability Primitives: `Money` Value Object (`BIGINT` Rial, fixed-scale `Decimal` rates, zero float), `Outbox` message table/dispatcher, and `Idempotency-Key` store with TTL.
- **FR-COR-07 [M]** Domain Event Bus + versioned `Hook` (Action/Filter) system with error isolation.

### 2.2 Iran Localization & Multilingual (`FR-IRN`, `FR-I18N`)
- **FR-IRN-01 [M]** Unified `Jalali` service (UTC stored in DB; Jalali input/display in `Asia/Tehran`), Jalali Date Picker component, editable official Iranian holidays + business hours table.
- **FR-IRN-02 [M]** `PersianNormalizer` (`ي→ی`, `ك→ک`, digits, ZWNJ hygiene) applied automatically across inputs, search, slugs, and imports.
- **FR-IRN-03 [M]** Iranian validators (`09xxxxxxxxx` mobile normalization, National ID checksum, 10-digit postal code, IBAN/Sheba) and Provinces/Cities seeder.
- **FR-IRN-04 [M]** `PdfRenderer` contract (RTL/shaping + embedded Persian font like Vazirmatn) and `MapProvider` contract (Neshan default + manual fallback).
- **FR-I18N-01 [M]** Multilingual engine from Day 1: `fa` (RTL, default, no prefix or configurable) + `en` (LTR, `/en/` prefix), per-locale slugs, per-locale menus, `hreflang` tags, and RTL/LTR direction switching.

### 2.3 Custom Post Types, Custom Fields & Content (`FR-CPT`, `FR-CNT`)
- **FR-CPT-01 [M]** Admin-configurable **Custom Post Types (CPT)** (slug, singular/plural labels, icon, supports: title/editor/thumbnail/revisions/builder, public/archive flags) and **Custom Taxonomies** (hierarchical or flat).
- **FR-CPT-02 [M]** **Custom Fields Engine**: field groups attached to CPTs, Pages, Posts, or Taxonomies; field types: text, textarea, richtext (sanitized), number, select, checkbox, toggle, media, Jalali date, relation, repeater; stored cleanly in structured JSON + indexed meta for filterable fields.
- **FR-CPT-03 [M]** Built-in default types: `page` (static, landing, system), `post` (blog with categories/tags, reading time, comments with moderation/anti-spam).
- **FR-CPT-04 [M]** Adapter contracts (`DataSourceRegistry`, `TemplateTypeRegistry`, `RouteResolverRegistry`) so heavy plugins (e.g., `Novera Commerce`) can back their own Eloquent tables while participating in routing, SEO, Search, and Page Builder.
- **FR-CNT-01 [M]** Workflow statuses: `draft`, `scheduled` (auto-published via Cron), `published`, `archived`; Content Revisions with one-click restore.
- **FR-CNT-02 [M]** Hierarchical multi-location Menus (per locale) and System Pages (404, 500, Maintenance/Coming Soon).

### 2.4 Media Library (`FR-MED`)
- **FR-MED-01 [M]** Folders, search, tags, alt/title metadata, usage tracking (warns before deleting in-use media).
- **FR-MED-02 [M]** Strict upload security: real MIME inspection, extension allowlist, safe randomized filenames, anti-polyglot checks, SVG sanitization, automatic WebP conversion + responsive `srcset` thumbnails.
- **FR-MED-03 [M]** Local/Public/Private (signed URLs) and S3-compatible storage drivers.

### 2.5 SEO & Database Search (`FR-SEO`, `FR-SRC`)
- **FR-SEO-01 [M]** Per-locale Meta Title/Description templates, Canonical URLs, Open Graph, `hreflang`, XML Sitemap Index (excluding draft/noindex), editable `robots.txt`, JSON-LD Schema.org (`Organization`, `WebSite+SearchAction`, `Article`, `Breadcrumb`).
- **FR-SEO-02 [M]** Unified `redirects` table (301/302): auto-created on slug change, loop/chain detection, 404 log, CSV import/export.
- **FR-SRC-01 [M]** `SearchProvider` contract with portable `DatabaseSearchProvider` default (Persian normalization, weighted title/slug/content, autocomplete, facets); replaceable by Meilisearch plugin without changing Core/UI.

### 2.6 Hybrid Blade + JSON Theme Engine (`FR-THM`)
- **FR-THM-01 [M]** Theme package (`extensions/themes/<id>/`): `theme.json`, `tokens.json`, `views/` (Blade layouts/partials), optional `templates/` (Page Builder JSON), `assets/`, `starter-kits/`.
- **FR-THM-02 [M]** Child Theme support and deterministic template resolution: `Page Override ← Site Customization / Builder Pro Template ← Child Theme ← Theme Default ← Core Fallback`.
- **FR-THM-03 [M]** Customizer: Design Tokens (colors, typography, spacing, radii), Local Font Library (WOFF2, zero external CDN calls), Light/Dark token toggle, live preview with Publish/Discard.
- **FR-THM-04 [M]** Themes consume ViewModels only; direct Repository/DB access in Blade is forbidden by Architecture Tests.

### 2.7 Plugin SDK & Untrusted License Client (`FR-PLG`)
- **FR-PLG-01 [M]** `plugin.json` manifest: `id` (`vendor/name`), SemVer, `core_compat`, dependencies, `capabilities`, `providers`, `routes`, `migrations`, `settings_schema`, `editor_bundles` (for Page Builder runtime host), `license_product_id`.
- **FR-PLG-02 [M]** Full lifecycle: Discovery → Validation → Dependency/ionCube check → Install (migrations) → Activate → Deactivate → Uninstall (preserves data by default; explicit "delete data" option).
- **FR-PLG-03 [M]** Capability enforcement at every Core Registry; Hook error isolation + auto-disable circuit breaker after N fatal errors; warning banner for unsigned third-party plugins.
- **FR-PLG-04 [M]** Open-source `LicenseClient` in Core acts strictly as an **untrusted token fetcher/cache** communicating with `Novera Cloud` over HTTPS; commercial plugins verify raw Ed25519 payloads independently.
- **FR-PLG-05 [M]** Developer CLI scaffolds: `make:plugin`, `make:block`, `make:provider`.

### 2.8 API Core, Ops & Security (`FR-API`, `FR-OPS`, `FR-SEC`)
- **FR-API-01 [M]** `/api/v1` via Sanctum (Token Abilities ∩ Role Permissions), RFC 7807 error format, cursor/offset pagination, `Idempotency-Key`, OpenAPI 3.1 generation, and outbound Webhooks (HMAC-SHA256, Outbox, retry, SSRF guard).
- **FR-OPS-01 [M]** **cPanel Web Installer**: checks PHP/extensions/permissions/DB → runs migrations/seeds → creates Super Admin → sets store/site basics → locks installer permanently. Supports both `public/` and direct `public_html/` extraction (with hardened `.htaccess`).
- **FR-OPS-02 [M]** Signed Core Updater (manual ZIP or optional `Novera Cloud`), mandatory pre-migration Backup (logical portable DB export + storage + extensions) & Restore, `/health` check (DB, Cron heartbeat, Queue, Disk, Security posture).
- **FR-SEC-01 [M]** Per-surface CSP headers, layered Rate Limiting, SSRF guard on outbound requests, Sudo Mode for sensitive changes, One-Click Emergency Mode (revokes tokens/sessions, pauses API/registrations).

---

## 3. Non-Functional Requirements
- **NFR-COR-01**: Zero Node.js required on production cPanel server; release ZIP extracts and installs in < 5 minutes.
- **NFR-COR-02**: All migrations, queries, and tests pass identically on MySQL 8.0+ and PostgreSQL 14+.
- **NFR-COR-03**: Default theme homepage loads with zero external CDN requests (all Persian fonts local WOFF2) and meets WCAG AA contrast.
