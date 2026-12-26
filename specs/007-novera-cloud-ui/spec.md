# SPEC-007: Novera Cloud — Admin Panel, Customer Portal & Release Distribution

**Status:** Ready for Implementation  
**Target Repo:** `novera-cloud`  
**Depends On:** `003-novera-cloud-licensing`

---

## 1. Purpose
Equip `novera-cloud` with a complete **Filament 5 Admin Panel** for internal operations, a **Customer / Agency Portal** (Blade + `@alpinejs/csp` + Tailwind 4) for managing licenses and domain transfers, and signed Release Manifest / ZIP download APIs consumed by `novera-core`.

---

## 2. Functional Requirements
- **FR-007-01 [M]** **Filament 5 Admin Panel (`/admin`)**:
  - `CloudProductResource` (create/edit commercial products: `builder-pro`, `commerce`).
  - `CloudLicenseResource` (issue new keys with raw-key one-time reveal, set entitlements/seat limit/expiry, revoke/reactivate).
  - `CloudActivationResource` (view active/staging domains, force-deactivate seats).
  - `CloudReleaseResource` (upload release ZIP, compute SHA-256, sign manifest with active asymmetric key).
  - `CloudSigningKeyResource` (rotate ECDSA/Ed25519 keys with audit trail).
- **FR-007-02 [M]** **Customer / Agency Portal (`/portal`)**:
  - Login via customer email + license key / OTP or password.
  - Dashboard listing owned licenses, active entitlements, seat usage (`1/5 used`), active & staging domains, one-click domain deactivation/transfer, and direct download of licensed plugin ZIPs.
- **FR-007-03 [M]** **Release Distribution API (`/api/v1/cloud/releases/*`)**:
  - `GET /releases/{product}/latest` (authenticated by license key + domain) → returns signed manifest (`version`, `min_core`, `sha256`, `signature_b64`, `changelog`).
  - `GET /releases/{product}/{version}/download` → streams/redirects signed ZIP for active license.
