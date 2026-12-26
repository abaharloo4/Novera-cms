# PLAN & TASKS — 009: Novera Showcase, Purchase Flow & Default Storefront UX

## Tasks (`009`)
- [x] **T01**: Add `cloud_orders` migration, `CloudOrder` model, and `CloudOrderResource` in `novera-cloud` Filament 5 Admin.
- [x] **T02**: Build `novera-cloud` public landing page (`/`) with Hero, Ecosystem overview, Free vs Pro comparison, Commerce highlights, Pricing cards, and FAQ (Blade + Tailwind 4 + `@alpinejs/csp`, Light/Dark support).
- [x] **T03**: Implement `CheckoutController` (`/checkout/{plan}` + callback) in `novera-cloud` to create customer accounts, process sandbox/gateway payment, issue licenses via `LicenseIssuer`, and display the one-time key + activation guide.
- [x] **T04**: Upgrade `novera-core` `DatabaseSeeder` and `novera-default` theme styles with a complete Persian homepage, About/Contact pages, header/footer menus, and sample blog posts.
- [x] **T05**: Add Pest Feature tests for `novera-cloud` landing, checkout → instant license issuance, and `novera-core` seeded storefront; verify PHPStan, Pint, and Vite builds.
