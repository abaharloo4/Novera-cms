# PLAN & TASKS — 008: Novera Commerce Full-Stack

## Technical Plan
- **Plugin Isolation**: `novera-commerce` lives in its own repository, bundles `Novera\LicenseGuard\` in `src/`/`vendor/`, and registers all routes, Filament resources, Page Builder blocks, and `SlotHydrator` handlers via `CommerceServiceProvider`.
- **Zero Core Leakage**: All tables are prefixed `commerce_*`; shopper accounts reuse Core's `members` table (`member` guard) without adding commerce columns to `novera-core`.
- **Frontend**: Storefront views ship in `resources/views/commerce/` (Blade + `@alpinejs/csp` + Tailwind 4), and Commerce Builder widgets compile via Vite library mode into `public/editor.js`.

## Tasks (`008`)
- [ ] **T01**: Create portable `commerce_*` migrations and Eloquent persistence models (`Product`, `ProductVariant`, `Category`, `Brand`, `Cart`, `Order`, `PaymentTransaction`, `Wallet`, `Shipment`, `Coupon`).
- [ ] **T02**: Implement `CatalogService`, `CartService` (guest token + merge on member login), `PlaceOrderService` (atomic reservation + idempotency + snapshot), and `ShippingCalculator`.
- [ ] **T03**: Implement Payment Gateways (`ZarinpalGateway`, `CardToCardGateway`, `CodGateway`) + server-to-server callback verification + `MemberOtpAuthService`.
- [ ] **T04**: Implement Filament 5 Commerce resources (`ProductResource`, `OrderResource`, `InventoryResource`, `CouponResource`, `ShippingZoneResource`, `PaymentReceiptResource`).
- [ ] **T05**: Build Storefront Blade + `@alpinejs/csp` views: `/shop` (with live facet filters), `/product/{slug}` (gallery + variation selector), Mini-Cart drawer, and `/cart`.
- [ ] **T06**: Build `/checkout` (OTP login, province/city selector, shipping/payment selection, Card-to-Card receipt upload) and `/account` (orders, digital downloads, addresses, wallet).
- [ ] **T07**: Build Commerce Page Builder blocks (`product_grid`, `product_gallery`, `product_price`, `add_to_cart`, `mini_cart`, `checkout_form`, `facet_filters`) + Vite `editor.js` bundle.
- [ ] **T08**: End-to-end Pest integration tests (100-concurrent-order oversell guard, double-submit idempotency, Zarinpal callback replay, LicenseGuard tamper test) + PHPStan L6 + Pint + Vite build.
