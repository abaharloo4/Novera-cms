# Novera CMS — Project Constitution (Spec Kit Stage 1)

This document defines the non-negotiable architectural, security, hosting, and quality invariants for the entire **Novera CMS** ecosystem (`Novera Core`, `Novera Page Builder`, `Novera Cloud`, and all Commercial Plugins). Every `spec.md`, `plan.md`, `checklist.md`, `tasks.md`, and code commit MUST obey this constitution.

---

## 1. Product & Licensing Invariants
1. **Open-Core Boundary**: `Novera Core` is 100% open-source, readable, unencoded PHP/TypeScript. It MUST operate 100% offline without calling `Novera Cloud`.
2. **Zero Commerce Leakage in Core**: `Novera Core` MUST NOT contain e-commerce tables, routes, controllers, or domain logic (`orders`, `cart`, `products`, `checkout`). Commerce attaches exclusively as a commercial plugin via Core extension registries.
3. **Anti-Copy Trust Boundary**: Open-source Core's `LicenseClient` is an untrusted token fetcher/cache. Every commercial (ionCube-encoded) plugin MUST independently verify the raw Ed25519-signed license payload from `Novera Cloud` against its own encoded public key.
4. **Non-Destructive License Expiry**: License expiry or temporary `Novera Cloud` downtime MUST NEVER break an already-published frontend site. Expired licenses restrict updates and Pro editing/creation only; temporary outages honor the offline grace period (14 days default).

## 2. Hosting & Stack Invariants
5. **cPanel Shared-Hosting First**: Release packages MUST run on standard Iranian cPanel shared hosting (PHP 8.2/8.3, MySQL 8.0.16+ / MariaDB LTS) with **zero server-side Node.js**. All frontend/editor assets (`public/build/`) and Composer dependencies (`vendor/`) are pre-built into release ZIPs.
6. **Dual Webroot Support**: Release ZIPs and the Web Installer MUST support both standard `public/` document roots and direct extraction into `public_html/` (with hardened `.htaccess` protecting sensitive directories).
7. **Queue & Scheduler Portability**: Every critical background task (scheduled publish, cache cleanup, license refresh, backup, notifications) MUST function via `Cron + Database Queue` without requiring a persistent Redis/Supervisor daemon.
8. **Database Portability**: Core and official plugins MUST run identically on **MySQL 8.0.16+**, **MariaDB LTS**, and **PostgreSQL 14+**. No database `ENUM` types, no PostgreSQL-only JSONB operators, and no vendor-specific raw SQL outside dedicated adapters. Status fields use `string` + application/check validation. CI tests MUST pass on both MySQL and PostgreSQL.

## 3. Architecture & Code Quality Invariants
9. **Modular Monolith inside Core**: Internal modules communicate via public Contracts and Domain Events. Cyclic dependencies are forbidden and enforced by Architecture Tests.
10. **Clean Layering**: Business logic lives strictly in `Action`, `Domain Service`, and `Value Object` classes. Eloquent models are Persistence-only. Controllers, Blade views, Filament resources, and API endpoints are thin presentation adapters sharing the exact same Application Services.
11. **Registry-Driven Extensibility**: Blocks, Templates, Data Sources, Post Types, Taxonomies, Admin Nav items, Settings schemas, Providers (PDF, Map, SMS, Payment, Shipping, Search), API scopes, and Webhook events MUST register through central Core registries with declared `capabilities`.
12. **Future Multi-Store Readiness**: Core MUST NOT use global mutable singletons or hard-coded single-site config assumptions, keeping future multi-store support viable without a rewrite.
13. **Anti-Slop Code & UI**:
    - No generic AI-slop aesthetics (meaningless purple/blue gradients, unmotivated bento grids, decorative glow effects). Every UI element must pass the purpose test.
    - No comments that merely restate what code does. Concise, direct implementations with zero speculative boilerplate.
    - WCAG AA contrast, keyboard accessibility, proper touch targets, and Mobile-first reflow.

## 4. Data, Money, Time & Persian Localization Invariants
14. **Persian-First & Multilingual-Ready**: Default locale is `fa` (RTL), secondary `en` (LTR). Zero hardcoded UI strings in code. All text inputs pass through `PersianNormalizer` (`ي→ی`, `ك→ک`, digits, ZWNJ hygiene).
15. **Typography & RTL Integrity**: Never apply CSS `letter-spacing` to Persian script; never split Persian words into per-character boxes; use CSS Logical Properties (`margin-inline`, `padding-inline`, `text-align: start`) and adequate line-height (≥ 1.6) so diacritics/dots never clip.
16. **Time Storage**: All timestamps are stored in **UTC Gregorian**. Jalali conversion occurs exclusively at the input/presentation boundary via Core's unified `Jalali` service.
17. **Financial Primitives in Core**: Core ships a `Money` Value Object (`BIGINT` in Rial, zero `float` arithmetic) and fixed-scale `Decimal` rates so commercial plugins (`Novera Commerce`) never touch floating-point math.
18. **Immutability & Idempotency**: Audit Logs, Outbox Messages, and financial ledgers are strictly Append-only. All sensitive mutations and webhooks enforce `Idempotency-Key`.

## 5. Security & Evidence-Gated Auditing Invariants
19. **Secure by Default**: CSRF protection, SameSite/HttpOnly/Secure cookies, per-surface CSP headers (Admin, Frontend, Page Builder), layered Rate Limiting, SSRF protection on all outbound URLs (blocking loopback/private/metadata ranges), strict MIME/extension/SVG upload sanitization, encrypted secrets at rest, and Sudo Mode for critical security changes.
20. **Page Builder Content Safety**: Normal users can NEVER execute arbitrary PHP or JavaScript. Rich text and Safe HTML pass through server-side allowlist sanitizers. Raw code requires explicit `builder.raw_code` permission, Sudo confirmation, and Audit logging.
21. **Evidence-Gated Security Verification**: Security audits require file/line evidence and full source-to-sink trace (untrusted input → reachable path → missing/bypassed guard). Automated XSS, CSRF, SSRF, Open Redirect, and Upload security tests are mandatory in CI.

## 6. Spec Kit Workflow Invariants
22. **No Code Before Tasks**: Every feature/project completes `spec.md` → `plan.md` → `checklist.md` → `tasks.md` before implementation begins.
23. **Traceability**: Every PR/commit references its task ID (`T01`, `T02`, ...) and requirement ID (`FR-*` / `NFR-*`).
24. **Definition of Done**: Spec updated, unit/feature/architecture tests green on MySQL & PostgreSQL, migrations reversible/backup-safe, RTL & translations verified, RBAC permissions + Audit events registered.
