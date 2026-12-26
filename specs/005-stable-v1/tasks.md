# TASKS-005: Novera CMS v1.0 — بک‌لاگ اجرایی

**Spec:** [spec.md](spec.md)  
**Plan:** [plan.md](plan.md)  
**Checklist:** [checklist.md](checklist.md)

> قواعد:
> 1. هر تسک فقط با کد + تست + شاهد پذیرش `[x]` می‌شود.
> 2. هر Commit باید `V1-P<phase>-T<nn>` و FR مرجع را ذکر کند.
> 3. تخمین‌ها نفر-روز (pd) و شامل تست/مستندات هستند.
> 4. ترتیب داخل هر فاز الزامی است، مگر وابستگی صریحاً خلاف آن را اجازه دهد.

---

## فاز ۰ — تثبیت پایه (۴۰ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P0-T01 | Audit وضعیت Spec↔Code و اصلاح `[x]`های نادرست در ۰۰۱/۰۰۲/۰۰۳ | — | 3 | FR-V1-01 |
| [ ] | V1-P0-T02 | ساخت ماتریس Traceability (FR↔Task↔Test↔Checklist) | T01 | 3 | FR-V1-01 |
| [x] | V1-P0-T03 | ADR رمزنگاری + هم‌ترازی Ed25519/ECDSA در Cloud و license-guard | T01 | 6 | FR-CLD-02/11، FR-PLG-04 |
| [x] | V1-P0-T04 | هارنس MySQL 8.0 / MariaDB LTS / PostgreSQL 14+ | — | 5 | NFR-COR-02 |
| [x] | V1-P0-T05 | حذف Float مالی؛ اصلاح `CustomFieldManager` و تست Arch | — | 3 | FR-COR-06 |
| [x] | V1-P0-T06 | اصلاح سریع امنیتی: CSP nonce-based، postMessage origin validation | — | 4 | FR-SEC-01، FR-PB-41 |
| [x] | V1-P0-T07 | افزودن وزیرمتن WOFF2 محلی + بازبینی RTL/letter-spacing | — | 4 | FR-IRN-01، NFR-COR-03 |
| [x] | V1-P0-T08 | CI برای Cloud/Builder Pro/Commerce + Matrix Core | T04 | 5 | FR-V1-08 |
| [ ] | V1-P0-T09 | خط‌مشی SemVer/شاخه/Changelog + PR Template | — | 2 | FR-V1-11 |
| [ ] | V1-P0-T10 | Baseline پوشش تست و آستانه‌ها | T08 | 2 | FR-V1-08 |
| [x] | V1-P0-T11 | `.env.example`، Secret Scanning، پاک‌سازی رازها | — | 1 | NFR-V1-06 |
| [x] | V1-P0-T12 | Freeze دامنه v1.0 و ثبت تصمیم‌های D1–D8 | — | 2 | FR-V1-01 |

**خروجی:** G0 — وضعیت صادق، سه دیتابیس سبز، تصمیم رمزنگاری، CI همهٔ ریپوها.

---

## فاز ۱ — عملیات Core (۱۰۰ pd)

### ۱A. نصب و استقرار

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [x] | V1-P1-T01 | Requirements Checker (PHP/Extension/Permission/DB) | P0 | 3 | FR-OPS-01 |
| [x] | V1-P1-T02 | Installer وب چندمرحله‌ای + اعتبارسنجی + پیام فارسی | T01 | 7 | FR-OPS-01 |
| [x] | V1-P1-T03 | Installer CLI (`novera:install`) + Idempotency | T02 | 4 | FR-OPS-01 |
| [x] | V1-P1-T04 | قفل دائمی Installer + Audit + تست نصب مجدد | T03 | 2 | FR-OPS-01 |
| [x] | V1-P1-T05 | Dual Webroot (`public/` و `public_html/`) | T02 | 3 | FR-OPS-01 |
| [x] | V1-P1-T06 | `.htaccess` سخت‌شده + تست دسترسی HTTP | T05 | 3 | FR-OPS-01، FR-SEC-01 |
| [x] | V1-P1-T07 | Release ZIP Pipeline (vendor + build، بدون Node) | T08 | 4 | NFR-COR-01 |

### ۱B. داده و چرخهٔ عمر

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [x] | V1-P1-T08 | Backup منطقی (DB/Storage/Extensions) + Retention | P0 | 5 | FR-OPS-02 |
| [x] | V1-P1-T09 | Restore + Verification + تست A→B | T08 | 5 | FR-OPS-02 |
| [x] | V1-P1-T10 | بکاپ اجباری پیش از Migration/Update | T08 | 3 | FR-OPS-02 |
| [x] | V1-P1-T11 | Updater امضاشده + Checksum + Maintenance + Rollback | T10 | 6 | FR-OPS-02 |
| [x] | V1-P1-T12 | Scheduler: انتشار زمان‌بندی، Outbox، کش، لایسنس، بکاپ | T08 | 5 | FR-CNT-01، اصل ۷ |
| [x] | V1-P1-T13 | Health Check + `/health` + ویجت ادمین + Cron Heartbeat | T12 | 3 | FR-OPS-02 |
| [x] | V1-P1-T14 | System Pages، robots، sitemap index | — | 4 | FR-CNT-02، FR-SEO-01 |

### ۱C. تجربهٔ ادمین

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [x] | V1-P1-T15 | کاربران/نقش‌ها/مجوزها + Super Admin غیرقابل حذف | — | 5 | FR-COR-02/03 |
| [x] | V1-P1-T16 | تنظیمات Typed + Secrets Masking | — | 4 | FR-COR-04 |
| [x] | V1-P1-T17 | Audit Log Viewer (فیلتر/DIFF/فقط‌خواندنی) | — | 3 | FR-COR-05 |
| [x] | V1-P1-T18 | CRUD محتوا/CPT + Workflow + Revision/Restore | T15 | 5 | FR-CPT-01/03، FR-CNT-01 |
| [x] | V1-P1-T19 | UI فیلدهای سفارشی (۱۲ نوع + Validation) | T18 | 4 | FR-CPT-02 |
| [x] | V1-P1-T20 | کتابخانهٔ مدیا (Folders/Alt/Usage/حذف محافظت‌شده) | T15 | 4 | FR-MED-01 |
| [x] | V1-P1-T21 | منوها + Taxonomies چندزبانه | T18 | 4 | FR-CNT-02، FR-I18N-01 |
| [x] | V1-P1-T22 | Redirects + 404 Log + CSV | T18 | 3 | FR-SEO-02 |
| [x] | V1-P1-T23 | Theme Customizer (Tokens/فونت/Preview/Publish) | T16 | 4 | FR-THM-03 |
| [x] | V1-P1-T24 | تکمیل Default Theme (Home/Archive/Single/Page/Search/404) | T23 | 4 | FR-THM-01/02 |
| [x] | V1-P1-T25 | CLI عملیاتی (backup/restore/update/health/license:refresh) | T08–T13 | 3 | FR-OPS-02 |

**خروجی:** G1 — نصب < ۵ دقیقه، Backup/Restore، Cron، ادمین قابل استفاده، پایلوت cPanel #1.

---

## فاز ۲ — API v1 و امنیت (۵۰ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [x] | V1-P2-T01 | Sanctum + Token Abilities ∩ Permissions | P1 | 4 | FR-API-01 |
| [x] | V1-P2-T02 | Auth API (login/logout/refresh + Rate Limit) | T01 | 3 | FR-API-01 |
| [x] | V1-P2-T03 | Content API (Entries/CPT/Revision/Publish) | T01 | 5 | FR-API-01 |
| [x] | V1-P2-T04 | Media API + Signed URL | T01 | 3 | FR-API-01، FR-MED-03 |
| [x] | V1-P2-T05 | Taxonomy/Menu/Settings API (Masked) | T01 | 3 | FR-API-01 |
| [x] | V1-P2-T06 | Webhook کامل (HMAC/Retry/Outbox/Replay) | T01 | 4 | FR-API-01 |
| [x] | V1-P2-T07 | OpenAPI 3.1 + Docs UI | T03–T06 | 4 | FR-API-01 |
| [x] | V1-P2-T08 | RFC 7807 + Pagination یکدست | T01 | 3 | FR-API-01 |
| [x] | V1-P2-T09 | Idempotency Store + TTL | T01 | 2 | FR-COR-06 |
| [x] | V1-P2-T10 | Sudo Mode + TOTP 2FA (UI + API) | T01 | 5 | FR-COR-02، FR-SEC-01 |
| [x] | V1-P2-T11 | Emergency Mode UI + ابطال توکن/سشن | T01 | 3 | FR-SEC-01 |
| [x] | V1-P2-T12 | تست امنیتی خودکار (XSS/CSRF/SSRF/Redirect/Upload) | T03–T11 | 5 | FR-SEC-01، FR-PB-SEC |
| [x] | V1-P2-T13 | CSP Nonce + حذف `unsafe-inline` | T12 | 3 | FR-SEC-01 |
| [x] | V1-P2-T14 | Audit Coverage همهٔ Mutations حساس | T03–T11 | 3 | FR-COR-05 |

**خروجی:** G2 — API مستند، امن، تست‌شده؛ Sudo/Emergency قابل دمو.

---

## فاز ۳ — Page Builder (۹۹ pd)

### ۳A. موتور و بلوک‌ها

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P3-T01 | Validator + Schema Version Migrator + Limits | P0 | 3 | FR-PB-01/05/41 |
| [ ] | V1-P3-T02 | BlockRegistry کامل + Capability + Schema-driven | T01 | 4 | FR-PB-10 |
| [ ] | V1-P3-T03 | Layout Grid/Flex + Responsive + Logical Properties | T02 | 4 | FR-PB-02/03 |
| [ ] | V1-P3-T04 | Heading/RichText/Image/Button + Alt Warning | T02 | 5 | FR-PB-11 |
| [ ] | V1-P3-T05 | Video/Icon/IconList/Gallery | T02 | 7 | FR-PB-11 |
| [ ] | V1-P3-T06 | Accordion/Tabs/Map/TrustBadges | T02 | 7 | FR-PB-11 |
| [ ] | V1-P3-T07 | Safe HTML + Raw Code Gate (Permission/Sudo/Audit) | T02 | 4 | FR-PB-40 |
| [ ] | V1-P3-T08 | Compiler + Critical CSS + Sanitizer | T02 | 5 | FR-PB-30 |
| [ ] | V1-P3-T09 | Dynamic Fragments + Cache Invalidation | T08 | 4 | FR-PB-31/32 |

### ۳B. ویرایشگر

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P3-T10 | iframe Bridge امن (`targetOrigin` دقیق + Sandbox) | P0-T06 | 4 | FR-PB-20/41 |
| [ ] | V1-P3-T11 | Zustand Store + Undo/Redo ≥۱۲۰ + Dirty | T10 | 4 | FR-PB-22 |
| [ ] | V1-P3-T12 | Drag/Drop + Layers + Multi-select + Keyboard | T11 | 7 | FR-PB-21 |
| [ ] | V1-P3-T13 | Inline Editing + Inspector (Simple/Advanced) | T12 | 6 | FR-PB-21/22 |
| [ ] | V1-P3-T14 | Autosave + Revision/Restore + Draft/Published | T11 | 5 | FR-PB-24 |
| [ ] | V1-P3-T15 | Quality Checker (Alt/Contrast/Heading/Links) | T14 | 4 | FR-PB-24 |
| [ ] | V1-P3-T16 | Block Library + Error Boundary | T13 | 4 | FR-PB-21/24 |
| [ ] | V1-P3-T17 | Runtime Plugin Host SDK + Slots | T10 | 4 | FR-PB-12 |
| [ ] | V1-P3-T18 | Frontend Rendering + Theme Resolution | T08/T09 | 4 | FR-PB-30/THM-02 |

### ۳C. کارایی و امنیت

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P3-T19 | Benchmark 500 Node (<100ms/<2s/<3s) | T12–T18 | 4 | NFR-PB-01/02/03 |
| [ ] | V1-P3-T20 | تست XSS/Upload/SVG/Polyglot | T07/T08 | 4 | FR-PB-40/41 |
| [ ] | V1-P3-T21 | Accessibility + RTL Audit | T13–T18 | 3 | FR-IRN-01، NFR-COR-03 |
| [ ] | V1-P3-T22 | پوشش Vitest/Pest/E2E | T19–T21 | 3 | FR-V1-08 |

**خروجی:** G3 — صفحهٔ ۵۰۰ نودی فارسی منتشر/بازیابی، ویرایشگر پایدار، امنیت و کارایی سبز.

---

## فاز ۴ — Cloud و لایسنس (۶۱ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P4-T01 | Domain/Migration نهایی (Product/Plan/License/Activation/Release) | P0-T03 | 3 | FR-CLD-01 |
| [ ] | V1-P4-T02 | License HTTP API (activate/deactivate/refresh/revoke) | T01 | 6 | FR-CLD-01/04 |
| [ ] | V1-P4-T03 | Domain Policy (Canonical/Staging/Seat) | T02 | 5 | FR-CLD-03 |
| [ ] | V1-P4-T04 | Grace/Expiry + Non-Destructive Degradation | T02 | 4 | FR-CLD-12 |
| [ ] | V1-P4-T05 | Signed Token (Ed25519/ECDSA + key_id + Canonical JSON) | T01 | 5 | FR-CLD-02 |
| [ ] | V1-P4-T06 | Release Manifest API | T05 | 4 | FR-CLD-20 |
| [ ] | V1-P4-T07 | Download API (URL زمان‌دار + Entitlement) | T06 | 4 | FR-CLD-20 |
| [ ] | V1-P4-T08 | Admin/Portal (License/Product/Release/Audit) | T02–T07 | 6 | FR-CLD-01/03 |
| [ ] | V1-P4-T09 | Core LicenseClient (Cache/Refresh/Banner) | P1 | 4 | FR-PLG-04 |
| [ ] | V1-P4-T10 | license-guard (Verify مستقل + Domain/Entitlement/Expiry) | T05 | 6 | FR-CLD-10/11 |
| [ ] | V1-P4-T11 | Key Management + Rotation + HSM/KMS اختیاری | T05 | 3 | NFR-CLD-02 |
| [ ] | V1-P4-T12 | ionCube CI واقعی (PHP 8.2/8.3 + ZIP امضا) | T06 | 5 | FR-CLD-21 |
| [ ] | V1-P4-T13 | تست Tamper/Offline/Expiry | T09/T10 | 3 | FR-CLD-11/12 |
| [ ] | V1-P4-T14 | Deploy/Backup/Monitoring Cloud | T08 | 3 | NFR-CLD-01 |

**خروجی:** G4 — چرخهٔ کامل لایسنس، Tamper سبز، ZIP واقعی روی cPanel.

---

## فاز ۷A — انتشار پلتفرم v1.0 (۳۰ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P7A-T01 | Code Freeze + RC1 + شاخهٔ release | P1–P4 | 2 | FR-V1-11 |
| [ ] | V1-P7A-T02 | رگرسیون کامل Checklistهای ۰۰۱/۰۰۲/۰۰۳/۰۰۵ | T01 | 6 | FR-V1-01 |
| [ ] | V1-P7A-T03 | Audit امنیتی با شاهد فایل/خط + Trace | T01 | 6 | FR-SEC-01، اصل ۲۱ |
| [ ] | V1-P7A-T04 | کارایی/A11y/RTL + رفع P0/P1 | T02 | 4 | NFR-V1-03/05 |
| [ ] | V1-P7A-T05 | مستندات Admin/Dev/SDK/Upgrade | T02 | 4 | FR-V1-09 |
| [ ] | V1-P7A-T06 | بسته‌بندی + SHA-256 + Signature | T03 | 2 | FR-V1-12 |
| [ ] | V1-P7A-T07 | تست ارتقا v0.9→v1.0 + Rollback | T06 | 2 | FR-V1-11 |
| [ ] | V1-P7A-T08 | پایلوت cPanel #2 (هر دو Webroot + MariaDB) | T07 | 2 | NFR-COR-01 |
| [ ] | V1-P7A-T09 | Release Notes + Known Issues | T02 | 1 | FR-V1-09 |
| [ ] | V1-P7A-T10 | GA + Playbook پشتیبانی | T08/T09 | 1 | FR-V1-12 |

**خروجی:** G7A — تگ `v1.0.0` و انتشار پایدار پلتفرم.

---

## فاز ۵ — Builder Pro (۸۷ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P5-T01 | اسکلت پلاگین + License Gate + Lifecycle | G7A | 4 | SPEC-004 §1.1 |
| [ ] | V1-P5-T02 | Theme Builder (Header/Footer/Single/Archive/Search/404) | T01 | 10 | SPEC-004 §1.1 |
| [ ] | V1-P5-T03 | Display Conditions (AND/OR + Server-side) | T02 | 6 | SPEC-004 §1.1 |
| [ ] | V1-P5-T04 | Dynamic Content ($bind + Tags + Loop Grid) | T01 | 8 | SPEC-004 §1.1 |
| [ ] | V1-P5-T05 | Popup Builder (Trigger/Frequency) | T01 | 6 | SPEC-004 §1.1 |
| [ ] | V1-P5-T06 | Form Builder (Multi-step + SMS/Email/Webhook) | T01 | 10 | SPEC-004 §1.1 |
| [ ] | V1-P5-T07 | Reusable Components + Slot Overrides | T01 | 6 | SPEC-004 §1.1 |
| [ ] | V1-P5-T08 | Custom CSS + Motion/Scroll | T01 | 8 | SPEC-004 §1.1 |
| [ ] | V1-P5-T09 | Pro Widgets (۷ مورد) | T01 | 9 | SPEC-004 §1.1 |
| [ ] | V1-P5-T10 | Governance (RBAC/Locked/Client-Safe) | T02–T09 | 7 | FR-PB-42 |
| [ ] | V1-P5-T11 | Revision Diff + Heartbeat + Private Preview | T10 | 5 | SPEC-004 §1.1 |
| [ ] | V1-P5-T12 | Import/Export امضاشده | T10 | 4 | SPEC-004 §1.1 |
| [ ] | V1-P5-T13 | تست + ionCube Release + cPanel | T01–T12 | 4 | FR-CLD-21 |

**خروجی:** نسخهٔ ۱٫۱ Builder Pro + Corporate/Portfolio.

---

## فاز ۶ — Commerce (۱۲۵ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P6-T01 | اسکلت + Architecture Test + License | G7A | 4 | SPEC-004 §2 |
| [ ] | V1-P6-T02 | Catalog (Product/Variant/Category/Brand/Attribute) | T01 | 8 | SPEC-004 §2 |
| [ ] | V1-P6-T03 | Pricing/Tax (Decimal/Rial/Zero Float) | T02 | 7 | FR-COR-06 |
| [ ] | V1-P6-T04 | Inventory + Atomic Reservation + Append-only | T02 | 9 | SPEC-004 §2 |
| [ ] | V1-P6-T05 | Cart (Guest/Member/Persistence) | T03/T04 | 6 | SPEC-004 §2 |
| [ ] | V1-P6-T06 | Checkout (Address/Shipping/Payment) | T05 | 8 | SPEC-004 §2 |
| [ ] | V1-P6-T07 | Orders 3-Axis State Machine + Guards | T06 | 7 | SPEC-004 §2 |
| [ ] | V1-P6-T08 | Payments (Zarinpal/Zibal/IDPay/COD/Card-to-Card) | T07 | 9 | SPEC-004 §2 |
| [ ] | V1-P6-T09 | Shipping (Post/Tipax/Chapar) | T06 | 6 | SPEC-004 §2 |
| [ ] | V1-P6-T10 | SMS/OTP + Notifications | T06 | 5 | SPEC-004 §2 |
| [ ] | V1-P6-T11 | Invoice Sequence + Wallet/Ledger | T07/T08 | 8 | FR-COR-06/18 |
| [ ] | V1-P6-T12 | Commerce Builder Blocks (۶+) | T02–T06 | 8 | SPEC-004 §2 |
| [ ] | V1-P6-T13 | Reports (Sales/Stock/Customer) | T07–T11 | 6 | SPEC-004 §2 |
| [ ] | V1-P6-T14 | WooCommerce Importer + SEO 301 | T02–T07 | 10 | SPEC-004 §2 |
| [ ] | V1-P6-T15 | Moadian Contract + Adapter | T08 | 4 | SPEC-004 §2 |
| [ ] | V1-P6-T16 | Load/Concurrency (Oversell صفر) | T04/T07 | 8 | SPEC-004 §2 |
| [ ] | V1-P6-T17 | Security (Payment/Upload/SSRF/Rate Limit) | T08–T10 | 5 | FR-SEC-01 |
| [ ] | V1-P6-T18 | E2E + Pilot خرید Sandbox | T12–T17 | 7 | SPEC-004 §2 |

**خروجی:** نسخهٔ ۱٫۲ Commerce.

---

## فاز ۷B — انتشار تجاری (۲۴ pd)

| وضعیت | ID | کار | وابستگی | pd | FR |
| :---: | :--- | :--- | :--- | ---: | :--- |
| [ ] | V1-P7B-T01 | Freeze + RC محصولات تجاری | P5/P6 | 3 | FR-V1-11 |
| [ ] | V1-P7B-T02 | رگرسیون + Tamper + License E2E | T01 | 6 | FR-CLD-11 |
| [ ] | V1-P7B-T03 | Audit امنیتی محصولات | T01 | 4 | FR-SEC-01 |
| [ ] | V1-P7B-T04 | پایلوت cPanel تجاری | T02 | 4 | NFR-COR-01 |
| [ ] | V1-P7B-T05 | مستندات مشتری/نصب | T02 | 3 | FR-V1-09 |
| [ ] | V1-P7B-T06 | بسته‌بندی/امضا/Changelog | T03 | 2 | FR-V1-12 |
| [ ] | V1-P7B-T07 | GA v1.1/v1.2 | T04–T06 | 2 | FR-V1-12 |

---

## خلاصهٔ شمارش

| فاز | تعداد تسک | نفر-روز |
| :--- | ---: | ---: |
| ۰ | ۱۲ | ۴۰ |
| ۱ | ۲۵ | ۱۰۰ |
| ۲ | ۱۴ | ۵۰ |
| ۳ | ۲۲ | ۹۹ |
| ۴ | ۱۴ | ۶۱ |
| ۷A | ۱۰ | ۳۰ |
| ۵ | ۱۳ | ۸۷ |
| ۶ | ۱۸ | ۱۲۵ |
| ۷B | ۷ | ۲۴ |
| **جمع** | **۱۳۵** | **۶۱۶** |
