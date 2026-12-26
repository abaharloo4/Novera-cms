# SPEC-008: Novera Commerce — Full-Stack Iranian E-Commerce Plugin

**Status:** Ready for Implementation  
**Target Repo:** `novera-commerce` (installable as standalone plugin inside `novera-core`)  
**Depends On:** `005-core-cms-full-ui`, `006-page-builder-full-ux`, `007-novera-cloud-ui`

---

## 1. Purpose
Transform `novera-commerce` from pure domain primitives into a **complete, installable Iranian E-Commerce plugin** for `novera-core` — covering database persistence, application services, Filament 5 Admin UI, full Blade + `@alpinejs/csp` Storefront UI, and Commerce Page Builder widgets.

---

## 2. Functional Requirements

### 2.1 Backend & Persistence (`FR-COM-BE`)
- **FR-008-01 [M]** Portable Migrations (`commerce_*` prefix, no `ENUM`, MySQL 8+ & PostgreSQL 14+): `commerce_categories`, `commerce_brands`, `commerce_products`, `commerce_product_variants`, `commerce_attributes`, `commerce_attribute_values`, `commerce_stock_items`, `commerce_stock_movements`, `commerce_stock_reservations`, `commerce_carts`, `commerce_cart_items`, `commerce_orders`, `commerce_order_items`, `commerce_order_addresses`, `commerce_order_status_history`, `commerce_payment_transactions`, `commerce_payment_receipts`, `commerce_wallets`, `commerce_wallet_transactions`, `commerce_shipping_zones`, `commerce_shipping_rates`, `commerce_shipments`, `commerce_coupons`, `commerce_invoices`.
- **FR-008-02 [M]** `CommerceServiceProvider`: registers `/shop`, `/product/{slug}`, `/cart`, `/checkout`, `/account`, `/payments/callback/{gateway}` routes, `DataSourceRegistry` product/cart bindings, `BlockRegistry` commerce widgets, and Filament admin navigation into `novera-core` (gated by `CommerceLicenseEnforcer`).
- **FR-008-03 [M]** `PlaceOrderService`: DB transaction + `IdempotencyStore` + `PricingEngine` + atomic `InventoryLedger` reservation + Snapshot creation + `OutboxPublisher` event.
- **FR-008-04 [M]** Payment Gateways (`PaymentGatewayInterface`): **Zarinpal** (sandbox + live), **Smart Card-to-Card** (receipt upload + timer + admin approval), **COD** (city/amount cap), and **Wallet** (`WalletLedger`).
- **FR-008-05 [M]** Shopper Auth on Core `members` table + `member` guard: mobile+OTP login & registration inside `/checkout` and `/account`, merging guest cart into member cart on login.

### 2.2 Admin Panel (`FR-COM-ADM` — Filament 5)
- **FR-008-06 [M]** `ProductResource` (simple, variable, digital/downloadable, variation generator, gallery via Core Media), `CategoryResource`, `BrandResource`.
- **FR-008-07 [M]** `OrderResource` (3-axis status transitions, order snapshot view, tracking code, partial/full refund, printable Persian RTL invoice).
- **FR-008-08 [M]** `InventoryResource` (stock-in/adjustment with mandatory reason), `CouponResource`, `ShippingZoneResource`, and `PaymentReceiptResource` (Card-to-Card approve/reject).

### 2.3 Storefront Frontend (`FR-COM-WEB` — Blade + `@alpinejs/csp` + Tailwind 4)
- **FR-008-09 [M]** **Shop & Archive (`/shop`)**: Persian-normalized search, facet filters (category, brand, price range, in-stock, on-sale), sorting, responsive product cards.
- **FR-008-10 [M]** **Product Detail (`/product/{slug}`)**: image gallery, variation selector updating price/stock live, quantity stepper, add-to-cart, description/specs tabs, verified-buyer reviews.
- **FR-008-11 [M]** **Slide-over Mini-Cart Drawer & `/cart`**: quantity updates, item removal, coupon code validation, live `PricingEngine` breakdown.
- **FR-008-12 [M]** **Checkout (`/checkout`)**: single/multi-step toggle, mobile+OTP guest login, Iranian Province/City selector (from Core Localization), shipping rate calculation, payment method selection (Zarinpal / Card-to-Card / COD / Wallet), order confirmation page.
- **FR-008-13 [M]** **Customer Account (`/account`)**: order history & tracking, digital downloads (signed URLs), saved addresses, wallet balance & ledger history.

### 2.4 Commerce Page Builder Blocks (`FR-COM-PB`)
- **FR-008-14 [M]** `novera-commerce/public/editor.js` + PHP slot renderers for: `commerce.product_grid`, `commerce.product_gallery`, `commerce.product_title`, `commerce.product_price`, `commerce.variation_selector`, `commerce.add_to_cart`, `commerce.mini_cart`, `commerce.cart_summary`, `commerce.checkout_form`, `commerce.facet_filters`.
