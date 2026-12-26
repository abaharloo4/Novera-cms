# Novera CMS v1.0 — Scope Freeze

**Reviewed:** V1-P0-T12  
**Status:** Approved

## 1. v1.0.0 Scope (Platform Stable)

Included in v1.0.0:
- Novera Core (installable cPanel CMS): Auth, RBAC, Settings, Audit, Money/Outbox/Idempotency, Jalali localization, Persian normalizer, Iranian validators, CPT engine, Custom Fields, Content workflow (draft/scheduled/published), Revisions, Menus, Media Library (sanitized uploads), SEO (meta, redirects, sitemap), Database Search, Theme Engine (Blade+JSON), Default Persian Theme, Plugin SDK, LicenseClient (untrusted token fetcher), API v1 (Sanctum, RFC 7807, OpenAPI, Webhooks), Security (CSP, SSRF, Rate Limit, Sudo, Emergency), Web Installer, Backup/Restore, Updater, Scheduler/Cron, Health Check
- Novera Page Builder (Free): Document engine, Grid/Flex layout, Base blocks, React/TS Editor SPA, Compiler (HTML+Critical CSS), Runtime Plugin Host
- Novera Cloud: License issuance API, Ed25519 signing, Domain binding, Staging allowlist, Grace period, Release Manifest API, license-guard SDK, ionCube CI pipeline

Excluded from v1.0.0 (deferred to v1.1+):
- Novera Builder Pro (Theme Builder, Dynamic Content, Popup/Form, Governance) → v1.1
- Novera Corporate / Portfolio Starter Kits → v1.1
- Novera Commerce (Catalog, Cart, Checkout, Payments, Inventory, Reports) → v1.2

## 2. Out-of-Scope (Post v1.2)
- Multi-store / Multi-tenant
- Native mobile app
- Public plugin marketplace
- Redis/Supervisor requirement (Cron + Database Queue only)
- Replacement of ionCube
