# Novera CMS — Open-Core Architecture & Product Design

**Date:** 2026-12-02  
**Status:** Finalized (Builder Check Resolved; Proceeding to Spec Kit)  
**Scope:** Master Architecture & Program Design (Approach 1: Core-First Open-Core)  
**Reference Context:** `novera-specs/` (v1.1 domain reference)

---

## 1. Intent & Why

Novera CMS is a **Persian-first, open-source Content Management System (CMS)** engineered to run reliably on standard **Iranian cPanel shared hosting** while delivering the architectural cleanliness of modern CMS platforms (like EmDash) and the visual flexibility of **Elementor**.

The business and product model is **Open-Core + Freemium**:
- **Open-Source Core (`Novera Core`)**: Free, unencoded, offline-capable CMS + Plugin SDK + Theme Engine + **Page Builder (Free)**. Designed for rapid adoption by Iranian developers, agencies, and site owners.
- **Commercial / Closed-Source Ecosystem**: Proprietary plugins — **`Novera Builder Pro`**, **`Novera Commerce`** (full Iranian e-commerce), **`Novera Corporate`**, **`Novera Portfolio`**, and Pro Starter Kits — controlled via a **central license server (`Novera Cloud`)** and protected against casual copying on shared hosting.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **cPanel-first deployability**: Installable via a pre-built release ZIP (compiled JS/CSS + `vendor/`) with a web Installer; zero server-side Node.js requirement; critical background jobs work via `Cron + Database Queue` (with optional Redis/Supervisor on VPS).
- **Flagship Visual Page Builder**: Fast, RTL-native, Grid/Flex layout engine (`Section → Container → Block`), isolated `iframe` canvas, pre-compiled HTML/CSS on Publish, and a clean **Elementor-style Free vs. Pro** split.
- **True Plugin-Driven Extensibility**: Everything beyond core CMS (Builder Pro, Commerce, Portfolio, Corporate, Payment/SMS/Shipping providers) attaches through stable Core registries and contracts without modifying Core files.
- **Anti-Copy Protection for Proprietary Plugins**: Domain-bound cryptographically signed licenses from `Novera Cloud` + ionCube encoding for closed-source PHP plugins, while keeping Core 100% open-source and unencoded.
- **Persian-First & Secure by Default**: Jalali calendar (UTC stored), Persian normalization (`ی/ک`/digits/ZWNJ), Iranian provinces/cities, WCAG AA RTL output, strict XSS/SSRF/CSRF defenses, and zero generic AI-slop UI.

### Non-Goals
- Multi-store / Multi-tenant SaaS in v1 (though Core forbids global singletons/static store config so multi-store remains possible later).
- Node.js / Cloudflare Workers / Astro runtime (ruled out by cPanel shared-hosting constraint).
- AI section generation, heatmaps, behavioral personalization, multi-vendor marketplace, native mobile apps, or full accounting software.
- OS-level process sandboxing for PHP plugins (impossible on shared PHP hosting; replaced by Capability enforcement in Registry + trust disclosure).

### Anti-Goals (Failure Conditions Even If Technically Working)
- **Commerce leaking into Core**: Core tables, routes, or services must never depend on e-commerce concepts (`orders`, `cart`, `products`).
- **Sluggish or broken RTL Page Builder**: Laggy Livewire round-trips on drag-and-drop, clipped Persian diacritics, `letter-spacing` on Persian script, or broken mobile reflow.
- **Fragile license lockouts**: A temporary outage of `Novera Cloud` must never take down an already-licensed customer website.
- **Node/CLI dependency on cPanel**: Requiring SSH or `npm run build` on a customer's cPanel host is a hard failure.

---

## 3. Constraints

1. **Hosting Profile**: Standard Iranian cPanel shared hosting (PHP 8.2/8.3, MySQL 8.0.16+ / MariaDB LTS, plus PostgreSQL 14+ support in Core via portable SQL — no DB `ENUM`, no JSONB-only features).
2. **Offline Core Guarantee**: `Novera Core` works 100% without `Novera Cloud`. Network calls to `Novera Cloud` occur only when managing/verifying licensed commercial plugins or optional update checks.
3. **Money & Data Integrity (Core Primitives)**: Core provides a `Money` Value Object (`BIGINT` Rial, zero floats), UTC timestamps, Append-only Audit Log, Outbox Pattern, and Idempotency Store so commercial plugins (especially `Novera Commerce`) inherit financial-grade foundations.
4. **UI & Accessibility**: Every UI element must pass the purpose test (Anti-Slop), WCAG AA contrast, keyboard navigation, and Persian RTL Logical Properties.

---

## 4. Approaches Considered

| Approach | Summary | Trade-offs | Verdict |
| :--- | :--- | :--- | :--- |
| **1. Core-First Open-Core** | Build `Novera Core` + `Page Builder (Free + Pro hooks)` first in a public repo; build `Novera Cloud` and proprietary plugins (`Builder Pro`, `Corporate/Portfolio`, `Commerce`) as separate private repos. | Cleanest separation; zero commerce leakage; fastest path to an open-source release and agency adoption. Commerce revenue arrives in Phase 4 rather than Phase 1. | **Selected** |
| **2. Commerce-Driven Open-Core** | Develop `Novera Core` (public) and `Novera Commerce` (private) simultaneously from Day 1. | Stress-tests Plugin SDK against e-commerce early, but doubles v1 scope and delays first usable release significantly. | Rejected |
| **3. Monolith-First → Extract Later** | Build `novera-specs` as a single commerce monolith, then split plugins later. | High risk of tangled dependencies, costly refactor, contradicts open-source Core + protected plugin goal. | Rejected |

**Mitigation for Approach 1's main risk**: Core defines key extension registries from Day 1 (`DataSourceRegistry`, `BlockRegistry`, `TemplateTypeRegistry`, `AdminNavRegistry`, `SettingsRegistry`, `ProviderRegistry`, `Hook/Event Bus`, `Money`, `Outbox`, `Idempotency`) so `Novera Commerce` can plug in cleanly later without breaking Core contracts.

---

## 5. System Architecture & Decisions

### 5.1 Repository & Distribution Topology

```text
[PUBLIC — Open-Source (MIT / GPLv3, decided in Plan)]
└── novera-core
    ├── Core Foundation (Modules, RBAC, Settings, Audit, Money, Outbox, Idempotency)
    ├── Iran Localization (Jalali, Normalizer, Provinces/Cities, PDF Contract)
    ├── Content, Media & Menus (Pages, Posts, Categories, Media Library, WebP)
    ├── SEO & Search Core (Meta, Sitemap, Schema.org, Redirects, DB Search)
    ├── Theme Engine & Customizer (Tokens, Local Fonts, Dark Mode, Child Themes)
    ├── Plugin SDK & License Client (Manifest, Capability Registry, Ed25519 Verifier)
    ├── Page Builder — FREE Core (Editor SPA, Document Engine, Compiler, Base Blocks)
    └── Ops & Security (cPanel Web Installer, Updater, Backup/Restore, Health, Hardening)

[PRIVATE — Commercial / Closed-Source (ionCube-encoded releases)]
├── novera-cloud          (Central License Server, Domain Binding, Signed Update/Download API, Build/Encode CI)
├── novera-builder-pro    (Elementor-Pro-equivalent plugin: Theme Builder, Dynamic Content, Popups, Forms, Pro Blocks)
├── novera-corporate      (Corporate & Agency vertical plugin + Starter Kits)
├── novera-portfolio      (Portfolio & Showcase vertical plugin + Starter Kits)
└── novera-commerce       (Full Iranian E-Commerce plugin suite: Catalog, Pricing, Inventory, Checkout, Orders, Payments, Shipping, Customers)
```

### 5.2 Technology Stack (cPanel-Ready)
- **Backend / Core**: Laravel (latest stable LTS/current version verified in Plan, PHP 8.2/8.3), Modular Monolith internal structure with Architecture Tests.
- **Admin CRUD Panel**: Filament (for standard CRUD: users, roles, posts, media, settings, plugin manager, redirects).
- **Page Builder Editor**: Standalone **React + TypeScript (Vite)** SPA mounted inside a Blade host page, rendering the live canvas inside an isolated **`iframe`** via a typed `postMessage` bridge. Pre-compiled into `public/build/` in every release ZIP.
- **Frontend / Storefront**: Pre-compiled **HTML + scoped Critical CSS** generated on Publish (visitors never parse raw JSON), hydrated with lightweight **Alpine.js** where interactivity is needed. Dynamic blocks render server-side with context-aware Fragment Cache.
- **Business Logic**: Strictly inside `Action / Domain Service / Value Object`. Eloquent is Persistence-only. Admin, Frontend, and `/api/v1` (Sanctum) share the same Application Services.

### 5.3 Page Builder: Elementor-Inspired Free vs. Pro Split

Both Free and Pro operate on the **same unified JSON document schema (`schema_version: 1`)** (`Document → Section → Container → Block`, Grid/Flex layout, no arbitrary absolute canvas except permitted Sticky/Fixed overlays). Fields for `bindings` and `conditions` exist in the Core schema from Day 1 so upgrading to Pro never requires migrating existing pages.

| Capability Area | **Page Builder Free (In `Novera Core`)** | **Page Builder Pro (`Novera Builder Pro` Plugin)** |
| :--- | :--- | :--- |
| **Layout Engine** | Section, Container (Grid/Flex), Responsive Breakpoints (Desktop/Tablet/Mobile), RTL Logical Properties | Sticky/Fixed advanced positioning, Nested Tabs/Accordions, Off-Canvas |
| **Editor UX** | Drag & Drop, Inline text editing, Layers tree, Undo/Redo (100 steps), Autosave, Basic Revisions, Autosaved Draft vs. Published, Simple/Advanced toggle | Copy/Paste across sites, Style Presets, Private Preview links, Revision Diff, Collaborative Edit Lock (Heartbeat), Scheduled Publish |
| **Design System** | Global Design Tokens (colors, typography, spacing, radii), Local Persian Font Library, Dark Mode tokens | Multiple Global Palettes, Global Widgets / Reusable Components with Slot Overrides & Usage Tracking |
| **Widgets / Blocks** | Heading, Rich Text, Image, Video (Upload/Aparat/YouTube), Button, Icon, Icon List, Divider, Spacer, Basic Gallery, Accordion, Tabs, Google/Neshan Map, Safe HTML, Trust Badges (Enamad/Samandehi) | Slider/Carousel, Post/Query Loop Grid, Testimonials, Pricing Table, Countdown, Animated Headline, Lottie, Before/After, Mega Menu, Table of Contents, Share/Social, Pro Commerce Blocks (via `Novera Commerce`) |
| **Theme Builder** | Static Pages & Landing Pages (`type: page`, `landing`, `system`) | **Full Theme Builder**: Visual Header, Footer, Single Post, Archive, Search, 404, and Custom Post Type templates with **Conditional Display Rules & Priority** |
| **Dynamic Content** | — *(Schema slots reserved)* | **Data Binding (`$bind`)** from Data Source Registry, **Dynamic Tags** (Jalali date, user name, custom fields), **Server-Side Display Conditions** (role, device, Jalali schedule, UTM, etc.) |
| **Conversion Tools** | — | **Popup Builder** (exit-intent, scroll, timer, frequency cap), **Visual Form Builder** (multi-step, Jalali date, webhook/email/SMS actions, anti-spam), Announcement Bar |
| **Styling & Motion** | Full visual style controls (spacing, border, shadow, normal/hover) | **Scoped Custom CSS** (sanitized), Motion/Scroll Effects, Parallax |
| **Governance & Agency** | Basic page edit/publish RBAC | **Role Manager per Block/Region**, **Locked Regions**, **Client-Safe Mode** (clients edit text/images only), Export/Import signed JSON, Pro Starter Kits |

### 5.4 Plugin SDK, Licensing & Anti-Copy Architecture
1. **Plugin Contract (`Novera Core`)**:
   - Every plugin ships a `plugin.json` manifest declaring `id`, `version`, `core_compat`, `dependencies`, `capabilities`, `providers`, `migrations`, `settings_schema`, and optional `license_product_id`.
   - Core enforces declared `capabilities` at every Registry entry point (`blocks.register`, `templates.register`, `datasources.register`, `providers.payment`, etc.).
   - Hook errors in plugins are isolated (logged + circuit-breaker auto-disable after N fatal errors) so a bad plugin cannot brick the admin panel.
2. **Central License Control (`Novera Cloud`)**:
   - **Activation**: Admin enters license key in Novera Core → `LicenseClient` sends `(license_key, domain, site_fingerprint, plugin_id, version)` over HTTPS to `Novera Cloud`.
   - **Signed Token**: `Novera Cloud` returns a short-lived **Ed25519-signed license payload** (domain, active entitlements/plugins, `issued_at`, `expires_at`, `grace_until`). Core verifies the signature locally using an embedded public key.
   - **Offline Resilience**: Periodic background refresh (e.g., every 24h via Cron). If `Novera Cloud` is unreachable, the plugin continues working normally through the grace window (e.g., 14 days) with a subtle admin notice.
   - **Degraded Behavior on Expiry**: Expired license stops updates and Pro editing/creation while keeping existing published frontend pages intact (never breaks live customer sites abruptly).
3. **Anti-Copy on cPanel**:
   - Commercial PHP plugin source files (specifically license-check hooks, Pro compilers, and proprietary domain services) are **ionCube-encoded** during the private CI release build before upload to `Novera Cloud`.
   - Installer/Plugin Manager checks for the `ionCube Loader` PHP extension before installing a commercial plugin and displays a clear Persian guide if the host needs it enabled.
   - `Novera Core` itself remains **100% plain, readable, open-source PHP**.

### 5.5 Mapping Existing `novera-specs/` to the New Topology
- **Into `Novera Core` (Open-Source)**: `001` (Core Foundation), `011` (Content & Media; Forms core hook), `012` + `014` + `015` (Free subset of Page Builder), `016` (Theme Engine), `017` (Plugin SDK + License Client), `018` (SEO & DB Search), `021` (API & Webhooks Core), `022` (Installer/Updater/Backup), `023` (Security), `025` (Iran Localization).
- **Into `Novera Builder Pro` (Commercial Plugin)**: `013` (Dynamic Content, Query/Loop, Display Conditions, Theme Builder), Form Builder (`011` Forms), Popup Builder (`010` Popups), Pro Governance (`015` Client-Safe Mode, Locked Regions, Custom CSS), Pro Blocks & Starter Kits.
- **Into `Novera Commerce` (Commercial Plugin Suite)**: `002`–`009`, `010` (Marketing), `019` (Notifications/OTP — or shared commercial/core module), `020` (Reports), `024` (Support/Batch Print), `026` (WooCommerce Migration).

### 5.6 Resolved Architectural & Product Decisions (Post-Builder-Check)

**User Decisions:**
1. **Custom Post Types & Custom Fields in Core**: `Novera Core` includes a lightweight, EmDash/WordPress-style **Custom Post Type (CPT) + Taxonomy + Custom Fields** engine so users and agencies can model Portfolio items, Services, Team members, etc. directly in the admin panel. Heavy vertical plugins (like `Novera Commerce`) may also own dedicated Eloquent tables and plug into Core routing, SEO, Search, and Page Builder via `DataSource` and `TemplateType` adapters.
2. **Multilingual-Ready from Day 1**: `Novera Core` is **Persian RTL default + English LTR secondary** from Day 1, with per-locale slugs/translations, URL prefix routing, `hreflang` + per-locale sitemaps, RTL/LTR direction switching in the Theme Engine, and per-locale compiled Page Builder cache.

**Architect Calls (for your review):**
3. **[Architect Call] Page Builder Runtime JS Plugin Host**: Core's Page Builder SPA uses a **Hybrid Extension Model** — declarative JSON schemas for standard block inspectors *plus* a **Runtime JS Plugin Host** (exposing shared React + Editor SDK globals and named UI extension slots) so commercial plugins (`Builder Pro`, `Commerce`) ship pre-compiled ESM/IIFE bundles loaded at runtime on cPanel with zero server-side Node.js and zero Pro code leaked into Core.
4. **[Architect Call] Independent Plugin-Side License Verification**: Open-source `Novera Core`'s `LicenseClient` acts **only as an untrusted token fetcher and cache**. Each ionCube-encoded commercial plugin independently verifies the raw Ed25519-signed license payload against its own embedded/encoded public key. Domain-binding allows `localhost`, `*.local`, `*.test`, and `staging.*` without consuming a paid seat, binds to canonical domain (not fragile shared-host IP), and supports self-service domain transfers in `Novera Cloud`.
5. **[Architect Call] Hybrid Blade + JSON Theme Engine**: Themes ship standard Blade layouts/partials + `tokens.json` + optional Page Builder JSON templates, using the resolution chain `Page Override ← Site Customization / Builder Pro Template ← Child Theme ← Theme Default ← Core Fallback`. This lets Project 1 ship a complete standalone CMS before Project 2/4A exist.
6. **[Architect Call] Strict Admin vs. Frontend User Separation**: Admin staff (`users` table, Filament guard, RBAC + TOTP) are strictly separated from frontend members/customers (`members` / `customers` table, frontend/API guard, mobile+OTP capable) to prevent role/uniqueness collisions and keep Commerce clean.
7. **[Architect Call] cPanel `public_html/` Dual-Layout Support**: Release ZIPs support both standard `public/` document root (VPS/addon domains) and **direct extraction into `public_html/`** (root `index.php` shim + hardened `.htaccess` blocking `.env`/`vendor/`/`storage/`/`app/` + Security Health Check warning + optional installer helper to relocate core files above `public_html/`).

---

## 6. Program Roadmap (4 Sequential Projects)

Because this spans four distinct products, we execute them sequentially (each getting its own Spec Kit cycle):

1. **Project 1 — `Novera Core` (CMS Foundation + Plugin/Theme SDK + cPanel Installer)**
   - Deliverable: Installable open-source Persian CMS on cPanel with RBAC, Iran Localization, Media, Pages/Posts, SEO, Theme Engine, Plugin/Capability Registry, `LicenseClient`, and cPanel Web Installer.
2. **Project 2 — `Novera Page Builder (Free)` + Pro Extension Surface**
   - Deliverable: React/TS `iframe` visual editor, `schema_version: 1` document model, Grid/Flex layout, Base Blocks, Compile-to-HTML/CSS renderer, Global Design Tokens, and clean hook points for `Builder Pro`.
3. **Project 3 — `Novera Cloud` (License & Release Server)**
   - Deliverable: Central license issuance/revocation panel, Ed25519 signing API, domain binding, signed plugin/core update server, and automated ionCube build pipeline.
4. **Project 4 — First Commercial Plugins**
   - **4A:** `Novera Builder Pro` + `Novera Corporate / Portfolio` (validates monetization, licensing, and ionCube end-to-end with lower domain complexity).
   - **4B:** `Novera Commerce` (full Iranian e-commerce plugin suite reusing `novera-specs` 002–009, 019, 020, 024, 026).

---

## 7. What Is Left to the Builder (Planning & Implementation Phase)

The following are intentionally deferred to the per-project Spec Kit `plan.md` and `tasks.md`:
- Exact pinned versions of Laravel, Filament, Livewire, React, and Vite (verified for compatibility at project init).
- Exact open-source license choice for `Novera Core` (MIT vs. GPLv3 — affects whether third-party forks must stay open).
- Exact PHP PDF library selection (e.g., mPDF vs. alternative) after Persian RTL snapshot tests.
- Database table column-level definitions, index tuning, and Filament resource UI layouts.
- Exact `Novera Cloud` hosting stack and domain name.
- Whether `Notifications/OTP` (`SPEC-019`) ships as a lightweight Core capability (useful for corporate/login too) with Iranian SMS provider plugins, or inside `Novera Commerce`.

---

## 8. Next Step After Approval

Once this design document is approved:
1. Initialize Spec Kit for **Project 1 (`Novera Core`)**: create `.specify/memory/constitution.md` (updated for Open-Core CMS rather than Commerce-first monolith).
2. Create `specs/001-novera-core/spec.md`, `plan.md`, `checklist.md`, and `tasks.md`.
3. Begin implementation only after `tasks.md` is finalized.
