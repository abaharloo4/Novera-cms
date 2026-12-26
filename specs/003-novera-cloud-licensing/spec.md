# SPEC-003: Novera Cloud (Central License, Update & Anti-Copy Server)

**Project:** 3 of 4  
**Priority:** MVP for Commercial Distribution (`[M]`)  
**Depends On:** [SPEC-001](file:///c:/Amir/work/projects/novera-cms/specs/001-novera-core/spec.md)  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)

---

## 1. Purpose
Provide the centralized, private **License, Entitlement, Release, and ionCube Build Server** that controls all closed-source Novera plugins (`Builder Pro`, `Corporate`, `Portfolio`, `Commerce`) so they cannot be casually copied on cPanel while keeping live customer sites resilient against temporary server outages.

---

## 2. Functional Requirements

### 2.1 License Issuance & Domain Binding (`FR-CLD-LIC`)
- **FR-CLD-01 [M]** Product & Plan Catalog: individual plugins (`builder-pro`, `corporate`, `portfolio`, `commerce`) and bundles, seat limits (1 site / 5 sites / Agency), expiry dates, and renewal history.
- **FR-CLD-02 [M]** **Ed25519 Signed License Tokens**: Activation returns a canonical JSON payload (`license_id`, `domain`, `entitlements[]`, `issued_at`, `expires_at`, `grace_until`, `key_id`) signed with an Ed25519 private key.
- **FR-CLD-03 [M]** **Agency-Friendly Domain Policy**:
  - Canonical domain binding (ignores `www.` and protocol; does NOT bind to fragile shared-host IP or PHP patch version).
  - Automatic free dev/staging allowlist (`localhost`, `127.0.0.1`, `*.local`, `*.test`, `staging.*`, `dev.*`) without consuming a paid seat.
  - Self-service domain deactivation/transfer in customer portal (with rate limit / audit log to prevent abuse).
- **FR-CLD-04 [M]** Instant revocation (for chargebacks/abuse) reflected on the next background token refresh.

### 2.2 Independent Plugin-Side Verification SDK (`FR-CLD-SDK`)
- **FR-CLD-10 [M]** Private PHP verification library (`novera/license-guard`) bundled **inside each ionCube-encoded commercial plugin**.
- **FR-CLD-11 [M]** Reads the raw signed token cached by open-source Core's `LicenseClient`, verifies the Ed25519 signature directly using the plugin's own **encoded public key** (ignoring any boolean status from Core), checks canonical domain match, entitlement match, and `expires_at` / `grace_until`.
- **FR-CLD-12 [M]** **Non-Destructive Degradation**:
  - Valid token → full features.
  - Within `grace_until` (14 days default) when `Novera Cloud` is unreachable → full features + subtle admin warning.
  - Expired/Revoked → blocks plugin updates and Pro editing/creation; **already-published frontend pages stay live**.

### 2.3 Signed Release Server & ionCube CI Pipeline (`FR-CLD-REL`)
- **FR-CLD-20 [M]** Release API returning signed Manifests (`version`, `min_core`, `sha256`, `signature`, `changelog`) and time-limited signed download URLs gated by active license entitlement.
- **FR-CLD-21 [M]** Automated CI Build Pipeline for commercial plugins: runs tests → compiles plugin React/Vite editor bundles (`public/editor.js`) → encodes proprietary PHP files with **ionCube** (targeting PHP 8.2 & 8.3) → signs release ZIP → publishes to `Novera Cloud`.

---

## 3. Non-Functional Requirements
- **NFR-CLD-01**: License verify/refresh endpoint responds in **< 150ms** (p95) and supports Ed25519 key rotation via `key_id`.
- **NFR-CLD-02**: Private signing keys stored strictly in encrypted secret storage / HSM / KMS, never in Git or plain `.env`.
