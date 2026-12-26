# SPEC-004: Commercial Vertical Plugins (Builder Pro, Corporate/Portfolio & Commerce)

**Project:** 4 of 4 (Phase 4A & Phase 4B)  
**Depends On:** [SPEC-001](file:///c:/Amir/work/projects/novera-cms/specs/001-novera-core/spec.md), [SPEC-002](file:///c:/Amir/work/projects/novera-cms/specs/002-page-builder/spec.md), [SPEC-003](file:///c:/Amir/work/projects/novera-cms/specs/003-novera-cloud-licensing/spec.md)

---

## 1. Phase 4A: `Novera Builder Pro` + `Novera Corporate / Portfolio`

### 1.1 `Novera Builder Pro` (Elementor-Pro Parity Plugin)
Plugs into `Novera Core` (`PageBuilder` Runtime JS Plugin Host + `TemplateTypeRegistry` + `DataSourceRegistry`) as an ionCube-encoded commercial plugin:
- **Theme Builder**: Visual Header, Footer, Single Post/CPT, Archive, Search, and 404 templates with conditional display rules, priority ordering, conflict warnings, and live sample-data preview.
- **Dynamic Content**: `$bind` Data Binding from Core/Plugin `DataSourceRegistry`, Dynamic Tags (Jalali dates, user/member info, CPT custom fields), and Query/Loop Grid with pagination/load-more and empty states.
- **Server-Side Display Conditions**: Nested AND/OR rules (role/group, device, Jalali date/time schedule, UTM, logged-in state) evaluated server-side without leaking hidden HTML.
- **Conversion & Design Tools**: Popup Builder (triggers & frequency caps), Visual Form Builder (multi-step, Jalali date, SMS/email/webhook actions, anti-spam), Global Reusable Components with Slot Overrides, Scoped Custom CSS (sanitized), Motion/Scroll Effects, and Pro Widgets (Slider, Testimonials, Pricing Table, Countdown, Mega Menu, Lottie, Before/After).
- **Agency Governance**: Per-block/region RBAC, Locked Regions, **Client-Safe Mode**, Revision Diff, Heartbeat Edit Lock, Private Preview links, Scheduled Publish, and Signed Export/Import.

### 1.2 `Novera Corporate` & `Novera Portfolio` Plugins
- Pre-configured CPTs (Services, Projects/Case Studies, Team, Careers, Testimonials), dedicated Pro widgets, and curated Anti-Slop Persian/Bilingual Starter Kits installable in one click via `Novera Cloud`.

---

## 2. Phase 4B: `Novera Commerce` (Full Iranian E-Commerce Suite)
Reuses the full domain depth of `novera-specs/` (`002`–`009`, `010`, `019`, `020`, `024`, `026`) implemented strictly as a **Commercial Plugin Suite** on top of `Novera Core`:
- **Plugs into Core via**: `RouteResolverRegistry` (`/shop`, `/product/{slug}`, `/cart`, `/checkout`, `/account`), `DataSourceRegistry` (product/cart/order bindings), `BlockRegistry` + Runtime JS Plugin Host (Commerce widgets: Product Gallery, Price, Variation Selector, Add-to-Cart, Mini-Cart, Checkout Form, Facet Filters), `ProviderRegistry` (Zarinpal/Zibal/IDPay/COD/Card-to-Card, Post/Tipax/Chapar, Iranian SMS Pattern providers, Tax Authority Moadian contract), and Core's `Money` (`BIGINT` Rial), `Outbox`, `Idempotency`, `Audit`, and `members` guard.
- **Financial & Concurrency Invariants**: Atomic stock reservations via append-only `Stock Movements`, 3-axis Order State Machine (`order_status`, `payment_status`, `fulfillment_status`), gap-free locked Invoice Sequences, immutable Payment Transactions & Wallet Ledger, and full WooCommerce Migration with SEO 301 preservation.
