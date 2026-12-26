# PLAN-003: Novera Cloud Technical Blueprint

**Spec:** [spec.md](file:///c:/Amir/work/projects/novera-cms/specs/003-novera-cloud-licensing/spec.md)

---

## 1. Architecture & API Contracts
- **App**: Dedicated private Laravel + Filament service (`novera-cloud`) deployed on your own VPS/cloud with PostgreSQL + Redis + S3/R2 artifact storage.
- **Endpoints (`/api/v1/cloud/`)**:
  - `POST /licenses/activate` — Validates key + domain + seat count → records activation → returns Ed25519-signed token.
  - `POST /licenses/refresh` — Refreshes active token (called every 24h by Core Cron) → enforces revocations/renewals.
  - `POST /licenses/deactivate` — Releases domain seat.
  - `GET /releases/{product}/latest` — Returns signed release manifest for active license.
  - `GET /releases/{product}/{version}/download` — Issues 5-minute signed S3/R2 download URL.
- **Database Schema**: `cloud_customers`, `cloud_products`, `cloud_plans`, `cloud_licenses`, `cloud_activations` (domain, is_staging, last_seen_at), `cloud_releases` (version, min_core, php_targets, sha256, signature, artifact_path), `cloud_signing_keys`, `cloud_audit_logs`.

---

## 2. Plugin-Side Guard (`novera/license-guard`)
- Uses PHP's native `sodium_crypto_sign_verify_detached()` (built into PHP 8.2/8.3 — zero external crypto packages needed on cPanel).
- Embedded inside every commercial plugin and compiled with **ionCube** so neither the public key nor the entitlement check can be patched in plain text.
- Caches verification result per request in memory (microsecond overhead).
