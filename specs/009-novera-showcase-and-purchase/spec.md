# SPEC — 009: Novera Cloud Product Showcase, Checkout & Core Default Storefront UX

## Goal
Provide a complete, production-ready Persian UI/UX for both:
1. **`novera-cloud` (Public Showcase + Purchase + Instant License Issuance)**: Replace the bare `/` → `/portal` redirect with a dedicated landing page introducing Novera CMS, Page Builder (Free vs Pro comparison), and Novera Commerce, plus a working self-service checkout flow that creates the customer account, processes payment (Sandbox/Zarinpal), issues a license key via `LicenseIssuer`, and directs the buyer to `/portal` to download ZIP releases and manage domains.
2. **`novera-core` (Rich Seeded Storefront Experience)**: Seed a realistic Persian homepage (`home`), `about-us`, `contact`, header/footer menus, and sample blog posts so a fresh CMS install immediately looks complete and polished in both Light and Dark mode.

## Scope & Routes

### `novera-cloud` Public & Purchase Flow
- `GET /`: Public Novera product landing page (Hero, Ecosystem overview, Free vs Pro comparison table, Commerce highlights, Pricing plans, FAQ, CTA to `/checkout` & `/portal`).
- `GET /checkout/{plan}`: Order summary + buyer email/name/password form + payment gateway selection (Sandbox instant test mode + Zarinpal-ready interface).
- `POST /checkout/{plan}`: Validates buyer, creates/updates `User`, creates `CloudOrder` record, initiates payment (or completes immediately in sandbox).
- `GET /checkout/callback/{order}`: Verifies payment, calls `LicenseIssuer::issueLicense(...)`, and displays the one-time raw license key (`NVR-...`) + 3-step cPanel/CMS activation guide + button to `/portal`.
- Database migration `create_cloud_orders_table` + `CloudOrder` model + `CloudOrderResource` in Cloud Filament 5 Admin.

### `novera-core` Default Storefront Polish
- Upgrade `DatabaseSeeder` to seed:
  - Rich `home` `BuilderDocument` (Hero section, 3-column feature grid, CTA banner)
  - `about-us` and `contact` `BuilderDocument` pages
  - Header and Footer `Menu` + `MenuItem` records
  - 2 published Persian `post` entries with `SearchIndexEntry` records so `/blog` and `/search` work out of the box
- Polish `novera-default` CSS/layout spacing, typography (`Vazirmatn`), and Light/Dark contrast.
