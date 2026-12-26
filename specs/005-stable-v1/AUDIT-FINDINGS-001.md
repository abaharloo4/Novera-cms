# AUDIT-FINDINGS-001: بررسی صحت ادعای تکمیل tasks (Spec↔Code)

**تاریخ:** ۸ دسامبر ۲۰۲۶  
**مبنا:** بررسی Read-only کد، مسیرها، تست‌ها و ورิร์ک‌فلوهای CI  
**نتیجه کلی:** بسیاری از تسک‌ها `[x]` علامت‌گذاری شده‌اند در حالی که کد/تست/شاهد پذیرش وجود ندارد. اینگونهبایستی به `[ ]` برگردانده شوند.

---

## ۱. Novera Core (`specs/001-novera-core/tasks.md`)

### تسک‌هایی که `[x]` هستند اما کد/تست آن‌ها نامکمل یا غیرفعال است

| ID | ادعای tasks.md | واقعیت کد | وضعیت صحیح | FR مرجع |
| :--- | :--- | :--- | :--- | :--- |
| T01 | Architecture Test + Modular Monolith | ModularMonolithTest وجود دارد، اما coverage تمام ماژول‌ها تأیید نشده | `[ ]` (بازبینی) | FR-COR-01 |
| T09 | Custom Fields Engine + UI فیلدها | `CustomFieldManager`/`EntryManager` layered هستند، **CRUD/UI فیلدها در ادمین وجود ندارد** | `[ ]` | FR-CPT-02 |
| T10 | Cron auto-publisher (`publishDueScheduled`) | `console.php` فقط `inspire` دارد، **هیچ دستور زمان‌بندی نشده است** | `[ ]` | FR-CNT-01 |
| T16 | Default Persian Theme کامل | فقط `app.blade.php` وجود دارد؛ child-theme/토کن vollständig/فونت محلی ناقص | `[ ]` | FR-THM-01/02/03 |
| T19 | `/api/v1` foundations | `ProblemDetails`/`SsrfGuard`/`WebhookSigner` وجود دارند، اما **هیچ `routes/api.php` و Controller API وجود ندارد** | `[ ]` | FR-API-01 |
| T21 | cPanel Web Installer | فقط `InstallerGuard` وجود دارد، **نصب‌کننده وب/CLI وجود ندارد** | `[ ]` | FR-OPS-01 |
| T22 | Backup/Restore | migrationها وجود دارند، اما **پیاده‌سازی بکاپ/ری‌استور وجود ندارد** | `[ ]` | FR-OPS-02 |
| T23 | HealthChecker + سchedular wiring | `HealthChecker` وجود دارد، اما **.commands/ق Trigger سchedular در console.php نیست** | `[ ]` | FR-OPS-02 |
| T24 | CI matrix همه ریپوها | فقط `novera-core` ci.yml دارد؛ cloud/builder-pro/commerce هیچ ورิร์ک‌فلو ندارند | `[ ]` | NFR-COR-02 |

### تسک‌هایی که `[x]` و به نظر می‌رسند انجام شده‌اند (نیاز به بازبینی تست)
T02–T08, T11–T15, T17, T18, T20 — کد پایه وجود دارد، اما تست‌های End-to-End و پذیرش réel نیاز به تکمیل دارند.

---

## ۲. Novera Cloud (`specs/003-novera-cloud-licensing/tasks.md`)

| ID | ادعای tasks.md | واقعیت کد | وضعیت صحیح | FR مرجع |
| :--- | :--- | :--- | :--- | :--- |
| T02 | Ed25519 signing | کد از **ECDSA P-256** (`OPENSSL_ALGO_SHA256`) استفاده می‌کند؛ **ناسازگاری با Spec** (اصل ۳، FR-CLD-02) | `[ ]` (تغییر رمزنگاری) | FR-CLD-02 |
| T05 | license-guard با ECDSA | موجود، اما **ECDSA نه Ed25519** — هم‌ترازی لازم است | `[ ]` | FR-CLD-10/11 |
| T06 | CI release pipeline (ionCube) | **هیچ `.github/workflows` در `novera-cloud` وجود ندارد** | `[ ]` | FR-CLD-21 |
| T01–T04 | migrations/issuer/schema | migrations cloud licensing وجود دارد؛ LicenseIssuer و AsymmetricSigner وجود دارد | `[x]` (تأیید اولیه) | — |

---

## ۳. Novera Page Builder (`specs/002-page-builder/tasks.md`)

T01–T08 (Backend/Blocks): کد backbone وجود دارد (DocumentService, Compiler, BlockRegistry, Sanitizer) اما **blok‌های Free کامل نیستند**.

T09–T15 (Editor SPA): `resources/builder/` وجود دارد اما ** ویرایشگر production-grade نیست** (Autosave/Revision/Quality Checker/Error Boundary کامل نیستند).

T16: فقط ۲ تست Vitest وجود دارد؛ **پوشش تست ناکافی است**.

---

## ۴. Novera Builder Pro و Commerce (`specs/004-commercial-verticals/`)

- **هیچ `tasks.md` وجود ندارد** (فقط `plan.md` و `spec.md`).
- `novera-builder-pro/src`: ۵ کلاس اسکلت (DisplayConditionEvaluator, BindingResolver, ClientSafeGuard, ProLicenseEnforcer, TemplateAssignmentResolver).
- `novera-commerce/src`: ۶ کلاس اسکلت (InventoryLedger, CommerceLicenseEnforcer, OrderStateMachine, PaymentGatewayInterface, WalletLedger, PricingEngine).
- هیچ Route/Controller/UI/تست/امکان قابل استفاده وجود ندارد.

---

## ۵. CI / workflows

| ریپو | ci.yml | MySQL+Postgres Matrix | Pent/PHPStan | Security Tests |
| :--- | :--- | :--- | :--- | :--- |
| novera-core | ✅ داره | ✅ | ⚠️ parcialmente | ⚠️움이 |
| novera-cloud | ❌ ندارد | ❌ | ❌ | ❌ |
| novera-builder-pro | ❌ ندارد | ❌ | ❌ | ❌ |
| novera-commerce | ❌ ندارد | ❌ | ❌ | ❌ |

---

## ۶. Českyना خلاصه اصلاحات موردنیاز برای `[x]` → `[ ]`

**core tasks.md:** T01, T09, T10, T16, T19, T21, T22, T23, T24 را به `[ ]` تبدیل کن.  
**cloud tasks.md:** T02, T05, T06 را به `[ ]` تبدیل کن (تغییر رمزنگاری + تسک جدید CI).  
**builder-pro:** tasks.md جدید بساز.  
**commerce:** tasks.md جدید بساز.
