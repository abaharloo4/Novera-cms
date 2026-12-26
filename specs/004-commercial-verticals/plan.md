# PLAN-004: Commercial Verticals Integration Plan

**Spec:** [spec.md](file:///c:/Amir/work/projects/novera-cms/specs/004-commercial-verticals/spec.md)

---

## 1. Execution Sequence
1. **4A-1 (`Novera Builder Pro`)**: Proves the Runtime JS Plugin Host (`editor.js`), `TemplateTypeRegistry`, `DataSourceRegistry`, `novera/license-guard`, and ionCube release pipeline end-to-end.
2. **4A-2 (`Novera Corporate` & `Novera Portfolio`)**: Proves Core's CPT/Custom Fields engine + Starter Kit import/export for Iranian agency websites.
3. **4B (`Novera Commerce`)**: Built in its own private repository using the proven SDK, decomposed into its own detailed `tasks.md` using `novera-specs/002`–`009` + `019`/`020`/`024`/`026` as domain specs:
   - Sub-milestone 4B.1: Catalog + Pricing Engine + Inventory (Atomic Reservations)
   - Sub-milestone 4B.2: Cart + Checkout + 3-Axis Orders + Zarinpal/Card-to-Card/COD + Shipping + SMS/OTP
   - Sub-milestone 4B.3: Commerce Page Builder Blocks + Reports + Support/Batch Print + WooCommerce Importer

---

## 2. Hard Isolation Rule
Every commercial plugin repo MUST include a CI Architecture Test verifying it runs cleanly against an unmodified release of `Novera Core` and passes the `license-guard` tamper test.
