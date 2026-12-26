# PLAN & TASKS — 007: Novera Cloud Admin & Customer Portal

## Tasks (`007`)
- [x] **T01**: Install Filament 5 + local `Vazirmatn` RTL font on `novera-cloud` and seed initial Cloud Super Admin + products (`builder-pro`, `commerce`).
- [x] **T02**: Implement Filament 5 resources: `CloudProductResource`, `CloudLicenseResource` (with one-time raw key modal), `CloudActivationResource`, `CloudReleaseResource`, and `CloudSigningKeyResource`.
- [x] **T03**: Implement `/api/v1/cloud/releases/{product}/latest` and signed download endpoint gated by active license entitlement.
- [x] **T04**: Build Customer / Agency Portal (`/portal`: Blade + `@alpinejs/csp` + Tailwind 4) for license overview, self-service domain deactivation/transfer, and release downloads.
- [x] **T05**: Write Pest Feature tests for Cloud Admin, Customer Portal domain transfer, and signed release downloads; verify PHPStan L6 + Pint + Vite build.
