# CHECKLIST-003 & TASKS-003: Novera Cloud

## Acceptance Gates
- [ ] Modifying open-source `Novera Core`'s `LicenseClient` to always return `true` FAILS to unlock an ionCube-encoded commercial plugin (verified by tamper test).
- [ ] Taking `Novera Cloud` offline keeps an activated site fully functional for the 14-day grace window, and expiring a license leaves published frontend pages intact.
- [ ] Activating on `localhost` or `staging.example.ir` succeeds without consuming a paid seat.
- [ ] CI pipeline produces a valid ionCube-encoded ZIP for PHP 8.2/8.3 that installs cleanly on a cPanel test environment.

## Implementation Tasks
- [x] **T01**: Scaffold private `novera-cloud` Laravel 13 app with `cloud_*` migrations on WAMP MySQL `novera_cloud`.
- [ ] **T02**: Implement asymmetric **Ed25519** key management (`key_id` rotation) and canonical JSON signing/verification (`AsymmetricSigner`) *(currently uses ECDSA P-256 / `OPENSSL_ALGO_SHA256` — mismatch with Spec; must reconcile per constitution principle 3 and FR-CLD-02)*.
- [x] **T03**: Implement `LicenseIssuer` (`activate`, `deactivate`, `revoke`, staging/localhost allowlist, seat limits, 14-day grace period).
- [x] **T04**: Implement `cloud_products` & `cloud_releases` schema for signed manifest distribution.
- [ ] **T05**: Build private `novera/license-guard` PHP package (`LicenseGuard` + `LicenseStatus`) using **Ed25519 (`ext-sodium`)** (100% cPanel compatible) with tamper-proof tests *(currently ECDSA P-256 — must reconcile with Spec Ed25519)*.
- [ ] **T06**: Build automated commercial plugin CI release pipeline template (`deploy/ci/commercial-plugin-release.yml`: Vite bundle + ionCube encoding + signed ZIP) *(no `.github/workflows` exist in novera-cloud yet)*.
