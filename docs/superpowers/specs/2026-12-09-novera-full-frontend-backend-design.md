# Novera Ecosystem — Full-Stack (Backend + Complete Frontend) Design Document

**Date:** 2026-12-09  
**Status:** Finalized (Builder Check Resolved; Spec Kits 005–008 Ready for Approval)  
**Focused Scope:** `novera-core` (CMS), `Page Builder` (Free + Pro), `novera-cloud`, `novera-commerce` *(Corporate/Portfolio deferred)*  
**Constitution:** [.specify/memory/constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Intent & Why

The backend domain foundations for `novera-core`, `Page Builder`, `novera-cloud`, and `novera-commerce` are in place and verified. However, a CMS and e-commerce platform is judged by its **complete end-to-end user experience**:
- **Site owners & agencies** need a full Persian RTL **Filament 5 Admin Panel** (entries, CPTs, custom fields, media library, menus, settings, plugins + licensing) and a **complete Elementor-grade Visual Page Builder** (Drag & Drop, inline editing, media picker, responsive styles, design tokens, and real Pro UI).
- **End-users / shoppers** need a fast, accessible, SEO-ready **Blade + Alpine.js + Tailwind 4 Storefront** (CMS blog/archives/search + full Iranian e-commerce: shop filters, product variations, cart drawer, checkout with Zarinpal/Card-to-Card/COD, and `/account`).
- **SaaS/Agency operators** need a complete **`novera-cloud` Admin & Customer Portal** to issue/revoke licenses, upload signed releases, and let customers manage domains.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **Unified Frontend Architecture**:
  - **Admin Panels (`novera-core` & `novera-cloud`)**: Filament 5 with local `Vazirmatn` font, full Persian RTL, role/permission-gated navigation.
  - **Visual Page Builder (`novera-core` + `novera-builder-pro` + `novera-commerce`)**: React 19 + TypeScript 7 + Vite 8 SPA with isolated `iframe` canvas, Drag & Drop, inline editing, media picker, responsive breakpoints, and Runtime JS Plugin Host (`window.__NOVERA_BUILDER__`).
  - **Public Storefront & Cloud Customer Portal**: Server-rendered Laravel Blade + Alpine.js + Tailwind 4 (pre-compiled into `public/build/` for cPanel), integrated seamlessly with Page Builder compiled HTML/CSS and dynamic fragment slots.
- **Anti-Slop UI & Accessibility**: Clean, purposeful Persian typography (zero `letter-spacing` on Persian, `line-height >= 1.6`, CSS Logical Properties, WCAG AA contrast, keyboard navigation, mobile-first reflow).
- **Zero-Node cPanel Parity**: Every JS/CSS asset (`app.css`, `app.js`, `main.tsx`, `editor.js`) is pre-compiled in `public/build/` or plugin `public/`.

### Non-Goals
- `novera-corporate` and `novera-portfolio` vertical packs (explicitly deferred until these 4 pillars are complete).
- Inertia.js / React SSR for Storefront (rejected in favor of Blade + Alpine.js for cPanel compatibility and instant SEO).
- Multi-store SaaS in v1.

### Anti-Goals
- Stub/placeholder UI buttons that have no backend action.
- Broken RTL layouts, missing local font files, or raw unescaped HTML in dynamic templates.
- `novera-core` importing or depending on `novera-commerce` tables or classes.

---

## 3. Selected Execution Approach (Approach 1: Layered Vertical Completion)

1. **Stage A — `005-core-cms-full-ui` (`novera-core` CMS Admin & Storefront)**:
   - Complete all missing Filament 5 admin resources: `EntryResource` (dynamic per-CPT & multilingual `fa`/`en` tabs + Custom Fields renderer), `FieldGroupResource`, `TaxonomyResource`, `MenuResource` (hierarchical builder), `MediaResource` (upload + folder + usage viewer), `SettingResource` (schema-driven), `PluginResource` (install ZIP, activate/deactivate, license key entry calling `novera-cloud`), `AuditLogResource`.
   - Complete Storefront CMS frontend: shared Header/Footer from `menus`, Blog/CPT archive (`/blog`, `/{postType}`), Single Entry (`/{postType}/{slug}`), Taxonomy archive, Live Search page + autocomplete (`/search`), and 404/500/Maintenance views.
2. **Stage B — `006-page-builder-full-ux` (Page Builder Free + Pro Full UX)**:
   - **Core Editor (`novera-core`)**: True HTML5/pointer **Drag & Drop** from Block Library & within Canvas/Layers; **Inline rich/text editing** directly in the `iframe`; **Media Picker Modal** connected to `MediaFile` API; **Responsive Breakpoint Style Controls** (`desktop`/`tablet`/`mobile` overrides for spacing, typography, colors, Grid/Flex columns, normal/hover); **Global Design Tokens Panel** (live preview + save to `theme_tokens`); all remaining Free blocks (`video`, `icon`, `icon_list`, `gallery`, `accordion`, `tabs`, `map`, `trust_badges`).
   - **Pro Editor (`novera-builder-pro`)**: Replace stub `editor.js` with compiled React/TS bundle (via Vite library mode) mounting real UI for **Dynamic Tag `$bind` Picker**, **Display Conditions Builder** (nested AND/OR), **Theme Builder Rules UI** (Header/Footer/Single/Archive assignment + conflict badge), **Global Components / Slot Overrides**, **Popup & Visual Form Builders**, and **Client-Safe Mode / Locked Regions toggles**.
3. **Stage C — `007-novera-cloud-ui` (`novera-cloud` Admin & Customer Portal)**:
   - Install **Filament 5** on `novera-cloud` with resources for `CloudProduct`, `CloudLicense` (generate key, view activations, revoke), `CloudActivation`, `CloudRelease` (upload signed ZIP + SHA-256), and `CloudSigningKey` (rotate keys).
   - Build **Customer Agency Portal** (Blade + Alpine.js + Tailwind 4): login via email/token, view owned licenses & entitlements, see active/staging domains, self-service domain deactivation/transfer, and download latest commercial plugin ZIPs.
   - Wire `novera-core` `PluginResource` + `LicenseRefreshCommand` to call `novera-cloud` HTTP API cleanly.
4. **Stage D — `008-novera-commerce-fullstack` (`novera-commerce` Complete Backend + Frontend)**:
   - **Backend & DB**: Portable migrations (`products`, `product_variants`, `categories`, `brands`, `carts`, `cart_items`, `orders`, `order_items`, `order_status_history`, `payment_transactions`, `wallets`, `wallet_transactions`, `shipments`, `shipping_zones`, `coupons`), `CatalogService`, `CartService`, `PlaceOrderService` (Idempotent + Atomic stock reservation), `ZarinpalGateway` + `CardToCardGateway` + `CodGateway`, `ShippingCalculator`, `MemberOtpAuthService`, and `CommerceServiceProvider` registering routes/datasources/blocks into `novera-core` registries.
   - **Admin Filament UI**: `ProductResource` (simple/variable/digital + variation matrix), `OrderResource` (3-axis status transitions, manual order, invoice view), `InventoryResource` (stock movements + adjustments), `CouponResource`, `ShippingZoneResource`, `PaymentReceiptResource` (Card-to-Card approval).
   - **Storefront Frontend (Blade + Alpine.js + Tailwind 4)**: `/shop` (with live Facet filters & Persian search), `/product/{slug}` (gallery, variation selector, stock badge, add-to-cart), **Slide-over Mini-Cart Drawer**, `/cart`, `/checkout` (single/multi-step, Iranian province/city selector, shipping method, Zarinpal/Card-to-Card/COD/Wallet), `/account` (orders, downloads, addresses, wallet ledger).
   - **Commerce Page Builder Blocks (`novera-commerce/public/editor.js` + PHP Renderers)**: `commerce.product_grid`, `commerce.product_gallery`, `commerce.product_price`, `commerce.add_to_cart`, `commerce.mini_cart`, `commerce.cart_summary`, `commerce.checkout_form`, `commerce.facet_filters`.

---

## 4. Resolved Integration Contracts (Post-Builder-Check Architect Calls)

1. **Plugin Packaging, Bootstrapping & cPanel Assets**: `novera-core` includes a `PluginBootstrapper` running at application boot that loads active plugins from the `plugins` table, registers their PSR-4 namespaces and `ServiceProvider`s from `plugin.json`, and copies `public/*` assets to `public/plugins/{slug}/` on activation. Commercial plugin ZIPs bundle `Novera\LicenseGuard\` directly inside their own `vendor/`/`src/` (no relative `../novera-cloud/` paths).
2. **Runtime JS Plugin Host Singleton (`006`, `008`)**: Core's `main.tsx` exposes `window.__NOVERA_REACT__`, `window.__NOVERA_REACT_DOM__`, and an expanded `window.__NOVERA_BUILDER__` SDK (`getDocument`, `getSelectedNode`, `updateNodeSetting`, `updateNodeStyle`, `updateNodeBindings`, `updateNodeConditions`, `subscribe`, `registerSlot`, `registerBlockRenderer`) plus a `novera:builder-ready` custom event. Commercial `editor.js` bundles compile via Vite library/IIFE mode referencing those globals so only one React/Zustand instance ever runs.
3. **Dynamic Slot Hydration & `@alpinejs/csp`**: `StorefrontController` passes compiled HTML and `dynamic_slots_json` through `SlotHydrator` (`HookBus` filters `builder.render.slots` and `builder.render.layout`) so `Builder Pro` and `Commerce` hydrate slots and evaluate server-side conditions/bindings. Storefront uses **`@alpinejs/csp`** (compiled in `resources/js/app.js`) so `SecurityHeadersMiddleware` keeps strict nonce-based CSP without `'unsafe-eval'`.
4. **Route Precedence**: Core's catch-all `StorefrontController` route is registered via `Route::fallback()` (after all plugin `ServiceProvider`s register `/shop`, `/product/{slug}`, `/cart`, `/checkout`, `/account`) and resolves `BuilderDocument` → `Entry` (CPT/Post) → `Taxonomy` in deterministic order.
5. **Builder Media Picker & Shopper Auth**: Page Builder's Media Picker calls session-authenticated `/admin/builder/media` routes (same `web` + `auth` guard as `PageBuilderController`). Shoppers authenticate against Core's existing **`members`** table + **`member` guard** (`config/auth.php`), while `novera-commerce` stores commerce-specific profiles/orders keyed by `member_id` (zero commerce leakage in Core).
6. **Multi-Entitlement Licensing & Releases**: When `novera-cloud` returns a signed token with `entitlements[]`, Core's `LicenseClient` caches it per entitled `product_id` in `license_tokens_cache`. `novera-cloud` also exposes `/api/v1/cloud/releases/{product}/latest` and signed ZIP download endpoints.

---

## 5. What Is Left to the Builder (Deferred to Spec Kit Plans)
- Exact Filament resource form field layouts and table filters per resource.
- Exact Alpine.js component state structures and Tailwind utility classes.
- Exact Vite library-mode build config for `novera-builder-pro` and `novera-commerce` `editor.js` bundles.
- Test data seeders for realistic Persian products, blog posts, and sample licenses.
