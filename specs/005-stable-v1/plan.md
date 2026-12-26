# PLAN-005: Novera CMS v1.0 — پلن اجرایی فازبندی‌شده

**Spec:** [spec.md](spec.md)  
**Tasks:** [tasks.md](tasks.md)  
**Checklist:** [checklist.md](checklist.md)  
**قانون اساسی:** [constitution.md](../../.specify/memory/constitution.md)  
**تاریخ مبنا:** دسامبر ۲۰۲۶

---

## ۱. خلاصهٔ مدیریتی

پروژه در وضعیت «اسکلت معماری قوی، محصول ناتمام» است. Domain Model، Migrationها، Registryها، قراردادها و بخشی از امنیت ساخته شده‌اند؛ اما مسیرهای کاربری واقعی (Installer، Admin، API، ویرایشگر کامل، Cloud HTTP API، پکیجینگ) وجود ندارند. هم‌زمان، `tasks.md`ها بسیاری از این موارد را `[x]` علامت زده‌اند؛ بنابراین اولین اقدام، **بازگرداندن صداقت به وضعیت پروژه** است.

این پلن ۸ فاز دارد (فاز ۷ به دو مرحلهٔ انتشار ۷A و ۷B تقسیم شده است):

| فاز | نام | خروجی اصلی | نفر-روز | مدت تقریبی |
| :---: | :--- | :--- | ---: | :---: |
| ۰ | تثبیت پایه و هم‌ترازی | حقیقت وضعیت، تصمیم‌های معماری، CI و محیط تست | ۴۰ | ۲–۳ هفته |
| ۱ | تکمیل عملیات Core | Installer، Backup/Restore، Updater، Scheduler، Admin، Release ZIP | ۱۰۰ | ۶–۸ هفته |
| ۲ | API v1 و امنیت | API کامل، OpenAPI، Webhook، Sudo/TOTP، تست‌های امنیتی | ۵۰ | ۴–۵ هفته |
| ۳ | Page Builder قابل انتشار | بلوک‌ها، ویرایشگر کامل، کامپایلر، کش، کارایی | ۹۹ | ۶–۸ هفته |
| ۴ | Cloud end-to-end | HTTP API، لایسنس، Release Server، ionCube، license-guard | ۶۱ | ۵–۶ هفته |
| ۷A | انتشار پلتفرم | RC، پایلوت cPanel، Audit، بسته‌بندی، GA v1.0 | ۳۰ | ۳–۴ هفته |
| ۵ | Builder Pro | Theme Builder، Dynamic Content، Popup/Form، Governance | ۸۷ | ۶–۸ هفته |
| ۶ | Commerce | Catalog تا Checkout، پرداخت، انبار، گزارش، مهاجرت | ۱۲۵ | ۱۲–۱۶ هفته |
| ۷B | انتشار تجاری | پایلوت، بسته‌بندی، GA v1.1/v1.2 | ۲۴ | ۲–۳ هفته |
| **جمع** | | | **۶۱۶** | **۹–۱۳ ماه با ۴ FTE** |

> **مرز v1.0:** فازهای ۰، ۱، ۲، ۳، ۴ و ۷A. این بخش با ۴ FTE حدود **۶ تا ۸ ماه** زمان می‌برد. فازهای ۵ و ۶ محصولات تجاری ۱٫۱ و ۱٫۲ هستند و می‌توانند موازی شوند.

---

## ۲. عکس وضعیت فعلی (Evidence Snapshot)

| حوزه | آنچه واقعاً وجود دارد | شکاف اصلی | تسک‌های نیازمند بازگشایی |
| :--- | :--- | :--- | :--- |
| Core Foundation | Module Manager، Hook Bus، RBAC، Settings، Audit، Money، Outbox | تست‌های مرزی و کاربرد واقعی در UI | — |
| Localization | `Jalali`، `PersianNormalizer`، Validatorها | Date Picker و Seederهای Provinces/Cities/Holidays در UI | بخشی از T06 |
| CPT/Fields | Registry، Migration، `EntryManager`، `CustomFieldManager` | CRUD ادمین، پنل فیلدها، فیلترها | T08، T09 |
| Content | Workflow و `publishDueScheduled()` | اتصال به Scheduler، بازبینی واقعی، System Pages | T10 |
| Media | `MediaSecurityGuard`، `MediaManager` | UI کتابخانه، WebP/srcset، Storage خصوصی/S3 | بخشی از T12 |
| SEO/Search | Redirect Manager، DatabaseSearchProvider | Sitemap/robots/JSON-LD کامل، Facetها | بخشی از T13/T14 |
| Theme | Resolver، TokenResolver، `novera-default` | فقط `app.blade.php`؛ Customizer، Child Theme، فونت محلی | T15، T16 |
| Plugin SDK | Manifest، Lifecycle، Registry، LicenseClient | CLI scaffold، تست چرخهٔ کامل | بخشی از T17/T18 |
| API | `ProblemDetails`، `SsrfGuard`، `WebhookSigner` | `routes/api.php`، Controller، Sanctum، OpenAPI | T19 |
| Ops | `InstallerGuard`، `HealthChecker`، `EmergencyMode` | Installer وب/CLI، Backup/Restore، Updater، `/health` | T21، T22، T23 |
| Scheduler | متد انتشار زمان‌بندی‌شده | `routes/console.php` فقط `inspire` دارد | T10 |
| Admin | ۳ Resource: BuilderDocument، PostType، Redirect | کاربران، نقش‌ها، محتوا، مدیا، منو، تنظیمات، Audit | T08–T13 |
| Page Builder | Schema، Compiler، Sanitizer، Registry، Editor Skeleton | بلوک‌های ناقص، UX ناقص، Autosave/Revision/Quality Checker | T07–T15 |
| Cloud | Migrations، Signer، Issuer، Release schema | HTTP API، Admin، Portal، Download API، CI واقعی | T01–T06 |
| license-guard | پکیج + تست | یکپارچگی با Release واقعی و Rotation | T05 |
| Builder Pro | Domain اسکلت | هیچ قابلیت قابل استفاده | بدون `tasks.md` |
| Commerce | Domain اسکلت | هیچ قابلیت قابل استفاده | بدون `tasks.md` |
| CI | فقط Core | Cloud/Pro/Commerce بدون Workflow | T24 |
| فارسی | نرمال‌ساز و Jalali | فونت وزیرمتن محلی و بازبینی RTL | T16 |

### ۲.۱. تسک‌هایی که باید از `[x]` به `[ ]` برگردند

- **Core:** T09 (UI فیلدها)، T10 (Scheduler)، T15/T16 (Customizer و Theme کامل)، T19 (API routes)، T21 (Installer UI)، T22 (Backup/Restore)، T23 (Health wiring)، T24 (CI چندریپویی و Release).
- **Page Builder:** T09 تا T15 (ویرایشگر production-grade نیست)، T16 (فقط ۲ تست Vitest).
- **Cloud:** T01 تا T06 (HTTP API، Admin، Portal، Pipeline واقعی وجود ندارد).
- **Commercial:** `specs/004-commercial-verticals/` فاقد `tasks.md` است؛ قبل از فاز ۵ باید ساخته شود.

---

## ۳. اصول حاکم بر اجرا

1. **Spec-First:** هیچ کدی بدون Task ID و FR مرجع نوشته نمی‌شود (اصل ۲۲ و ۲۳).
2. **Evidence over Claim:** «انجام شد» فقط با تست سبز + شاهد اجرایی + به‌روزرسانی Checklist.
3. **Open-Core Boundary:** Core هرگز Commerce را نمی‌شناسد؛ همهٔ اتصال‌ها از Registryها.
4. **cPanel First:** هر تصمیم فنی باید روی PHP 8.2/8.3، MySQL/MariaDB و بدون Node/Redis/Supervisor قابل اجرا باشد.
5. **Persian First:** RTL، جلالی، نرمال‌سازی و فونت محلی، شرط پذیرش هر UI است.
6. **Security by Default:** تست امنیتی بخشی از Definition of Done است، نه فاز پایانی.
7. **Small Releases:** انتشار RCهای مکرر از فاز ۱ به بعد؛ بازخورد زودتر، ریسک کمتر.

---

## ۴. فاز ۰ — تثبیت پایه و هم‌ترازی (۲–۳ هفته)

### هدف
حذف ادعاهای نادرست، تثبیت تصمیم‌های معماری، آماده‌سازی محیط تست چنددیتابیسی و بستن شکاف‌های امنیتی/فارسی سریع‌الاجرا.

### کارها

| ID | کار | خروجی | معیار پذیرش |
| :--- | :--- | :--- | :--- |
| V1-P0-T01 | Audit وضعیت Spec ↔ Code | جدول شکاف + اصلاح `tasks.md`ها | هیچ `[x]` بدون شاهد باقی نماند |
| V1-P0-T02 | ماتریس Traceability | FR ↔ Task ↔ Test ↔ Checklist | ۱۰۰٪ FRهای ۰۰۱–۰۰۴ پوشش داده شوند |
| V1-P0-T03 | تصمیم و هم‌ترازی رمزنگاری | ADR + پیاده‌سازی Ed25519 یا ECDSA | Spec و Code یک الگو داشته باشند |
| V1-P0-T04 | هارنس دیتابیس | Docker/WAMP برای MySQL، MariaDB، PostgreSQL | `migrate:fresh` روی هر سه سبز |
| V1-P0-T05 | حذف Float مالی | اصلاح `CustomFieldManager` و Audit کل کد | Architecture Test وجود `float` را رد کند |
| V1-P0-T06 | اصلاحات سریع امنیتی | CSP، `postMessage`، iframe sandbox، SSRF | تست‌های امنیتی پایه سبز |
| V1-P0-T07 | فونت و تایپوگرافی فارسی | وزیرمتن WOFF2 محلی + بازبینی RTL | صفر درخواست CDN؛ صفر `letter-spacing` فارسی |
| V1-P0-T08 | CI برای هر چهار ریپو | Workflowهای lint/test/build | همهٔ ریپوها روی PR اجرا شوند |
| V1-P0-T09 | خط‌مشی نسخه و شاخه | SemVer، `main/develop/release`، Changelog | سند + Template PR |
| V1-P0-T10 | Baseline تست و پوشش | گزارش پوشش + آستانه‌ها | آستانهٔ حداقلی تعریف و اعمال شود |
| V1-P0-T11 | محیط و رازها | `.env.example`ها، Secret Scanning | هیچ راز واقعی در Git نباشد |
| V1-P0-T12 | Freeze دامنهٔ v1.0 | سند تصمیم + لیست Out-of-Scope | تأیید ذی‌نفع |

### تصمیم کلیدی T03
طبق قانون اساسی (اصل ۳ و FR-CLD-02/11) الگوی رسمی **Ed25519** است. کد فعلی Cloud از **ECDSA P-256** استفاده می‌کند. گزینه‌ها:

- **A (توصیه‌شده):** مهاجرت به Ed25519 با `ext-sodium`؛ نگهداری Verifier سازگار با ECDSA برای دورهٔ گذار و Rotation با `key_id`.
- **B:** اصلاح Spec به ECDSA P-256 و پذیرش انحراف از قانون اساسی (نیازمند تصویب رسمی).
- **C:** پشتیبانی دوگانه دائمی (پیچیدگی و سطح حمله بیشتر — توصیه نمی‌شود).

### خروجی فاز (G0)
- وضعیت واقعی مستند و تأییدشده.
- سه دیتابیس در CI.
- تصمیم رمزنگاری ثبت‌شده.
- شکاف‌های امنیتی/فارسی سریع بسته شده.
- هیچ تسک نادرست `[x]` باقی نمانده.

---

## ۵. فاز ۱ — تکمیل عملیات Core (۶–۸ هفته)

### هدف
Core از «کتابخانهٔ Domain» به «CMS نصب‌پذیر و قابل اداره» تبدیل شود.

### ۵.۱. نصب و استقرار

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P1-T01 | Requirements Checker (PHP، Extension، Permission، DB) | پیام فارسی دقیق برای هر نقص |
| V1-P1-T02 | Installer وب چندمرحله‌ای | DB → Migration/Seed → Super Admin → Site → Lock |
| V1-P1-T03 | Installer CLI و Idempotency | `novera:install` برای CI/پایلوت |
| V1-P1-T04 | قفل دائمی Installer | تلاش مجدد → ۴۰۳/۴۰۴ + Audit |
| V1-P1-T05 | Dual Webroot | نصب در `public/` و `public_html/` |
| V1-P1-T06 | `.htaccess` سخت‌شده | مسدودسازی `.env`، `vendor`، `storage`، `app` |
| V1-P1-T07 | Release ZIP Pipeline | ZIP شامل `vendor/` و `public/build/`، بدون Node |

### ۵.۲. داده و چرخهٔ عمر

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P1-T08 | Backup منطقی | Schema + Data + Media + Extensions |
| V1-P1-T09 | Restore و Verification | بازیابی A→B با حفظ محتوا/تنظیمات |
| V1-P1-T10 | بکاپ اجباری پیش از مهاجرت | Update بدون بکاپ معتبر متوقف شود |
| V1-P1-T11 | Updater امضاشده | Manifest + SHA-256 + Maintenance + Rollback |
| V1-P1-T12 | Scheduler کامل | انتشار زمان‌بندی، Outbox، کش، لایسنس، بکاپ |
| V1-P1-T13 | Health Check | `/health` + ویجت ادمین + Cron Heartbeat |
| V1-P1-T14 | System Pages | 404/500/Maintenance/Coming Soon + robots + sitemap |

### ۵.۳. تجربهٔ ادمین

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P1-T15 | مدیریت کاربران/نقش‌ها/مجوزها | RBAC کامل + Super Admin غیرقابل حذف |
| V1-P1-T16 | تنظیمات Typed + Secrets | فرم Schema-driven + Masking |
| V1-P1-T17 | Audit Log Viewer | فیلتر/جستجو/DIFF + فقط‌خواندنی |
| V1-P1-T18 | CRUD محتوا و CPT | ایجاد/ویرایش/انتشار + Revision/Restore |
| V1-P1-T19 | UI فیلدهای سفارشی | همهٔ ۱۲ نوع فیلد + اعتبارسنجی |
| V1-P1-T20 | کتابخانهٔ مدیا | Folders، Alt، Usage، حذف محافظت‌شده |
| V1-P1-T21 | منوها و Taxonomies | چندزبانه + Hierarchical |
| V1-P1-T22 | Redirects و 404 Log | CSV Import/Export + Loop Detection |
| V1-P1-T23 | Theme Customizer | Tokens، فونت محلی، Light/Dark، Preview/Publish |
| V1-P1-T24 | تکمیل Default Theme | Homepage/Archive/Single/Page/Search/404 |
| V1-P1-T25 | CLI عملیاتی | `backup`، `restore`، `update`، `health`، `license:refresh` |

### ۵.۴. پذیرش فاز (G1)
- نصب تازه < ۵ دقیقه در هر دو Webroot.
- Backup/Restore A→B بدون داده‌گمشدگی.
- Cron بدون Worker پایدار.
- ادمین می‌تواند یک سایت واقعی فارسی را بدون کدنویسی اداره کند.
- پایلوت cPanel #1 با شاهد انجام شده.

---

## ۶. فاز ۲ — API v1 و امنیت (۴–۵ هفته)

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P2-T01 | Sanctum + Abilities | Abilities ∩ Permissions |
| V1-P2-T02 | Auth API | ورود/خروج/Refresh + Rate Limit |
| V1-P2-T03 | Content API | Entries، CPT، Revision، Publish |
| V1-P2-T04 | Media API | Upload امن + Signed URL |
| V1-P2-T05 | Taxonomy/Menu/Settings API | فقط مجاز و Masked |
| V1-P2-T06 | Webhook کامل | HMAC، Retry، Outbox، Replay Protection |
| V1-P2-T07 | OpenAPI 3.1 | تولید خودکار + Docs |
| V1-P2-T08 | RFC 7807 + Pagination | خطاها و صفحه‌بندی یکدست |
| V1-P2-T09 | Idempotency | TTL + Replay امن |
| V1-P2-T10 | Sudo Mode + TOTP | تغییرات حساس + UI |
| V1-P2-T11 | Emergency Mode UI | ابطال توکن/سشن + Pause API |
| V1-P2-T12 | تست امنیتی خودکار | XSS/CSRF/SSRF/Open Redirect/Upload |
| V1-P2-T13 | CSP غیر‌نویس (Nonce) | حذف `unsafe-inline` از Style |
| V1-P2-T14 | Audit Coverage | همهٔ Mutations حساس |

### پذیرش (G2)
- OpenAPI با نمونهٔ قابل اجرا.
- تست‌های امنیتی در CI با شاهد.
- هیچ Endpoint بدون Ability/Permission.
- Sudo و Emergency Mode قابل نمایش در دمو.

---

## ۷. فاز ۳ — Page Builder قابل انتشار (۶–۸ هفته)

### هدف
Editor از «Skeleton» به ابزار واقعی طراحی صفحه برسد؛ خروجی کامپایل‌شده امن، سریع و RTL-native باشد.

### ۷.۱. موتور و بلوک‌ها
| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P3-T01 | Validator و Schema Migration | Depth/Node/Size + Migration بدون داده‌گمشدگی |
| V1-P3-T02 | BlockRegistry کامل | Schema-driven + Capability + Versioning |
| V1-P3-T03 | Layout Grid/Flex | Desktop/Tablet/Mobile + RTL/LTR |
| V1-P3-T04 | Heading/RichText/Image/Button | Alt Warning + Sanitization |
| V1-P3-T05 | Video/Icon/IconList/Gallery | Aparat/YouTube/Upload |
| V1-P3-T06 | Accordion/Tabs/Map/TrustBadges | Accessibility + Fallback |
| V1-P3-T07 | Safe HTML و Raw Code Gate | Permission + Sudo + Audit |
| V1-P3-T08 | Compiler + Critical CSS | Scoped + بدون JSON در Frontend |
| V1-P3-T09 | Dynamic Fragments + Cache | Invalidation روی Publish/Token/Entity |

### ۷.۲. ویرایشگر
| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P3-T10 | iframe Bridge امن | `targetOrigin` دقیق + Sandbox |
| V1-P3-T11 | Store/Undo/Redo | ≥ ۱۲۰ مرحله + Dirty State |
| V1-P3-T12 | Drag/Drop + Layers + Multi-select | Valid-parent + Keyboard |
| V1-P3-T13 | Inline Editing + Inspector | Simple/Advanced |
| V1-P3-T14 | Autosave + Revision/Restore | ≤ ۱۰s + عدم آسیب به Published |
| V1-P3-T15 | Quality Checker | Alt/Contrast/Heading/Link |
| V1-P3-T16 | Block Library + Error Boundary | جستجو + Crash Isolation |
| V1-P3-T17 | Plugin Host SDK | `window.NoveraBuilderSDK` + Slots |
| V1-P3-T18 | Frontend Rendering + Theme | Template Resolution کامل |

### ۷.۳. کارایی و امنیت
| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P3-T19 | Benchmark 500 Node | Edit < 100ms، Compile < 2s |
| V1-P3-T20 | تست XSS/Upload | Payloadها حذف شوند |
| V1-P3-T21 | Accessibility/RTL Audit | WCAG AA + Logical Properties |
| V1-P3-T22 | پوشش تست | Unit + Feature + E2E حداقلی |

### پذیرش (G3)
- یک صفحهٔ واقعی فارسی با ۵۰۰ نود ساخته، منتشر و بازیابی شود.
- ویرایشگر بدون خطای کنسول و بدون نشتی CSS.
- تست‌های امنیتی و کارایی سبز.

---

## ۸. فاز ۴ — Cloud و لایسنس end-to-end (۵–۶ هفته)

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P4-T01 | Domain/Migration نهایی | Products، Plans، Licenses، Activations، Releases |
| V1-P4-T02 | License HTTP API | activate/deactivate/refresh/revoke |
| V1-P4-T03 | Domain Policy | Canonical + Staging Allowlist + Seat |
| V1-P4-T04 | Grace و Expiry | ۱۴ روز + عدم آسیب به Frontend |
| V1-P4-T05 | Signed Token | Ed25519/ECDSA + `key_id` + Canonical JSON |
| V1-P4-T06 | Release Manifest API | version/min_core/sha256/signature/changelog |
| V1-P4-T07 | Download API | URL زمان‌دار + Entitlement |
| V1-P4-T08 | Admin/Portal | مدیریت لایسنس، محصول، Release، Audit |
| V1-P4-T09 | Core LicenseClient | Cache + Refresh Command + Banner |
| V1-P4-T10 | license-guard | Verify مستقل + Domain/Entitlement/Expiry |
| V1-P4-T11 | Key Management | رمزنگاری + Rotation + HSM/KMS اختیاری |
| V1-P4-T12 | ionCube CI واقعی | PHP 8.2/8.3 + ZIP امضاشده |
| V1-P4-T13 | تست Tamper/Offline | دستکاری Core پلاگین را باز نکند |
| V1-P4-T14 | Deploy/Backup/Monitoring | Cloud production-ready |

### پذیرش (G4)
- چرخهٔ خرید → فعال‌سازی → استفاده → تمدید → ابطال → Grace کامل.
- تست Tamper سبز.
- ZIP واقعی روی cPanel نصب شود.
- p95 < 150ms در محیط تست.

---

## ۹. فاز ۷A — انتشار پلتفرم v1.0 (۳–۴ هفته)

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P7A-T01 | Code Freeze + RC1 | شاخهٔ `release/1.0` |
| V1-P7A-T02 | رگرسیون کامل | همهٔ Checklistهای ۰۰۱–۰۰۳ + ۰۰۵ |
| V1-P7A-T03 | Audit امنیتی | شاهد فایل/خط + Trace |
| V1-P7A-T04 | کارایی/A11y/RTL | گزارش + رفع P0/P1 |
| V1-P7A-T05 | مستندات | Admin/Dev/SDK/Upgrade |
| V1-P7A-T06 | بسته‌بندی و امضا | ZIP + SHA-256 + Signature |
| V1-P7A-T07 | تست ارتقا | v0.9 → v1.0 با بکاپ/Rollback |
| V1-P7A-T08 | پایلوت cPanel #2 | هر دو Webroot + MySQL/MariaDB |
| V1-P7A-T09 | Release Notes | Changelog + Known Issues |
| V1-P7A-T10 | GA | تگ `v1.0.0` + Playbook پشتیبانی |

---

## ۱۰. فاز ۵ — Builder Pro (۶–۸ هفته)

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P5-T01 | اسکلت پلاگین + License Gate | نصب/فعال‌سازی/غیرفعال‌سازی |
| V1-P5-T02 | Theme Builder | Header/Footer/Single/Archive/Search/404 |
| V1-P5-T03 | Display Conditions | AND/OR + Server-side |
| V1-P5-T04 | Dynamic Content | `$bind` + Tags + Loop Grid |
| V1-P5-T05 | Popup Builder | Trigger + Frequency Cap |
| V1-P5-T06 | Form Builder | Multi-step + SMS/Email/Webhook |
| V1-P5-T07 | Reusable Components | Slot Overrides |
| V1-P5-T08 | Custom CSS + Motion | Sanitized + Scoped |
| V1-P5-T09 | Pro Widgets | Slider/Testimonials/Pricing/Countdown/MegaMenu/Lottie/BeforeAfter |
| V1-P5-T10 | Governance | RBAC + Locked Regions + Client-Safe |
| V1-P5-T11 | Revision Diff + Heartbeat + Private Preview | تعارض و قفل ویرایش |
| V1-P5-T12 | Import/Export امضاشده | Signed Package |
| V1-P5-T13 | تست + Release | ionCube + Tamper + cPanel |

---

## ۱۱. فاز ۶ — Commerce (۱۲–۱۶ هفته)

### ۶.۱. کاتالوگ، قیمت، انبار
- Product/Variant، Category/Brand/Attribute، Pricing/Tax، Inventory + Atomic Reservation، Stock Movements.
### ۶.۲. سبد، پرداخت، سفارش
- Cart، Checkout، 3-Axis Order State Machine، Payment (Zarinpal/Zibal/IDPay/COD/Card-to-Card)، Shipping (Post/Tipax/Chapar)، SMS/OTP، Invoice Sequence، Wallet/Ledger.
### ۶.۳. یکپارچگی و مهاجرت
- Commerce Blocks، Reports، Batch Print، WooCommerce Importer + SEO 301، Moadian Contract، Load/Security Tests.

| ID | کار | معیار پذیرش |
| :--- | :--- | :--- |
| V1-P6-T01 | اسکلت + Architecture Test | Core دست‌نخورده |
| V1-P6-T02 | Catalog | CRUD + Media + SEO |
| V1-P6-T03 | Pricing/Tax | Decimal + Rial + Zero Float |
| V1-P6-T04 | Inventory | Reservation اتمیک + Append-only |
| V1-P6-T05 | Cart | Guest/Member + Persistence |
| V1-P6-T06 | Checkout | Address + Shipping + Payment |
| V1-P6-T07 | Orders | State Machine + Transition Guard |
| V1-P6-T08 | Payments | Sandbox + Callback + Idempotency |
| V1-P6-T09 | Shipping | Provider Registry |
| V1-P6-T10 | SMS/OTP | Pattern Provider + Rate Limit |
| V1-P6-T11 | Invoice/Wallet | Gap-free + Immutable |
| V1-P6-T12 | Builder Blocks | Product/Price/Variation/Cart/Checkout/Filters |
| V1-P6-T13 | Reports | Sales/Stock/Customer |
| V1-P6-T14 | WooCommerce Importer | Product/Order/SEO 301 |
| V1-P6-T15 | Moadian Contract | Adapter + Test |
| V1-P6-T16 | Load/Concurrency | Oversell صفر |
| V1-P6-T17 | Security | Payment/Upload/SSRF/Rate Limit |
| V1-P6-T18 | E2E + Pilot | خرید واقعی Sandbox |

---

## ۱۲. ترتیب و مسیر بحرانی

```mermaid
flowchart LR
    P0[فاز ۰: تثبیت] --> P1[فاز ۱: عملیات Core]
    P0 --> P3[فاز ۳: Page Builder]
    P1 --> P2[فاز ۲: API و امنیت]
    P1 --> P4[فاز ۴: Cloud]
    P2 --> P3
    P3 --> P5[فاز ۵: Builder Pro]
    P4 --> P5
    P3 --> P6[فاز ۶: Commerce]
    P4 --> P6
    P2 --> P7A[فاز ۷A: GA v1.0]
    P3 --> P7A
    P4 --> P7A
    P7A --> P5
    P7A --> P6
    P5 --> P7B[فاز ۷B: GA v1.1/v1.2]
    P6 --> P7B
```

**مسیر بحرانی v1.0:** `P0 → P1 → P2 → P3 → P4 → P7A`.  
**موازی‌سازی مجاز:** P3 از پایان P0؛ P4 از پایان P1؛ P5 و P6 پس از P3+P4 (و ترجیحاً پس از GA پلتفرم).

### سناریوهای زمان‌بندی

| سناریو | تیم | v1.0 پلتفرم | کل برنامه |
| :--- | :--- | :---: | :---: |
| حداقلی | ۳ FTE | ۷–۹ ماه | ۱۲–۱۶ ماه |
| مبنا | ۴ FTE | ۶–۸ ماه | ۹–۱۳ ماه |
| فشرده | ۶ FTE | ۴–۵ ماه | ۷–۹ ماه |

> اعداد بر پایهٔ ۶۱۶ نفر-روز و ۲۰٪ بافر هماهنگی/بازبینی محاسبه شده‌اند. اگر تیم کمتر از ۳ نفر باشد، ترتیب فازها باید سریالی شود و زمان به‌شدت افزایش می‌یابد.

---

## ۱۳. ماتریس تست و محیط

| لایه | ابزار | پوشش |
| :--- | :--- | :--- |
| Unit | Pest | Money، Jalali، Normalizer، Validator، Compiler |
| Feature | Pest | Auth، CPT، Media، SEO، API، Installer |
| Architecture | Pest Arch | Cyclic deps، Float، Repository در Blade |
| Frontend | Vitest + Testing Library | Store، Undo/Redo، Plugin Host |
| E2E | Playwright | نصب، انتشار، خرید، لایسنس |
| Security | تست‌های اختصاصی | XSS/CSRF/SSRF/Upload/Sudo |
| Performance | Benchmark + Lighthouse | 500 Node، صفحهٔ گرم، p95 |
| DB Matrix | MySQL 8.0، MariaDB LTS، PostgreSQL 14/16 | Migration + Suite |
| cPanel | محیط واقعی | نصب/بکاپ/ارتقا/هر دو Webroot |

**قاعده:** SQLite فقط برای Unit سریع؛ Feature و Migration باید روی سه موتور اصلی سبز باشند (اصل ۸ و ۲۴).

---

## ۱۴. CI/CD و مهندسی انتشار

### ۱۴.۱. Pipeline هر ریپو
1. `composer validate` + `pint --test`
2. `phpstan analyse` (Level 6)
3. `php artisan test` روی MySQL و PostgreSQL
4. `npm ci && npm run typecheck && npm test && npm run build`
5. Architecture Tests
6. Security Tests
7. آپلود Artifact (ZIP/گزارش پوشش)

### ۱۴.۲. Pipeline انتشار
1. Tag `vX.Y.Z`
2. Build فرانت (`public/build/`)
3. `composer install --no-dev --optimize-autoloader`
4. حذف فایل‌های توسعه/راز
5. تولید ZIP + SHA-256
6. امضای Manifest
7. Smoke Test روی محیط شبیه cPanel
8. انتشار در Cloud + Changelog

### ۱۴.۳. نسخه‌گذاری
- SemVer سخت‌گیرانه.
- `schema_version` برای Page Builder و Migrationها.
- سازگاری: `core_compat` در `plugin.json`.
- هیچ تغییر شکننده در Patch؛ تغییر شکننده فقط Major.

---

## ۱۵. Definition of Done (هر تسک)

یک تسک فقط وقتی `[x]` می‌شود که:

- [ ] کد با معماری لایه‌بندي (Action/Domain/Adapter) نوشته شده.
- [ ] تست Unit/Feature مربوطه اضافه و سبز است.
- [ ] روی MySQL و PostgreSQL سبز است (در صورت ارتباط با DB).
- [ ] Migration برگشت‌پذیر و Backup-safe است.
- [ ] RTL/ترجمه/نرمال‌سازی بررسی شده.
- [ ] Permission و Audit Event ثبت شده.
- [ ] مستندات/Changelog به‌روز شده.
- [ ] Commit/Task ID و FR مرجع دارد.
- [ ] Checklist مربوطه با شاهد به‌روز شده.

---

## ۱۶. ریسک‌ها

| ریسک | احتمال | اثر | کاهش |
| :--- | :---: | :---: | :--- |
| Scope Creep (خصوصاً Commerce) | بالا | بحرانی | Freeze فاز ۰ + Change Control |
| ادعای تکمیل بدون کد (Spec Drift) | بالا | بالا | Audit T01 + Evidence Gate |
| ناسازگاری Ed25519/ECDSA | متوسط | بالا | تصمیم D2 در فاز ۰ |
| محدودیت‌های cPanel (Extension/ionCube) | متوسط | بالا | پایلوت زودهنگام + Matrix |
| Oversell/باگ مالی در Commerce | متوسط | بحرانی | Reservation اتمیک + تست هم‌زمانی |
| کارایی Page Builder روی هاست اشتراکی | متوسط | بالا | Benchmark مستمر + Critical CSS |
| تحریم/دسترسی به سرویس‌ها | متوسط | متوسط | Provider قابل تعویض + Fallback |
| وابستگی به یک نفر | بالا | بالا | مستندسازی + Pair Review |
| کمبود تست واقعی مرورگر | متوسط | متوسط | Playwright از فاز ۱ |
| نبود فونت/لایسنس وزیرمتن | کم | متوسط | بسته‌بندی محلی + بررسی مجوز |

---

## ۱۷. حاکمیت اجرا

- **جلسهٔ هفتگی Gate:** بررسی پیشرفت، مسدودکننده‌ها، تغییر دامنه.
- **تختهٔ وضعیت:** `Backlog → Ready → In Progress → Review → Evidence → Done`.
- **Change Control:** هر درخواست جدید باید FR، تأثیر زمانی و تصمیم را ثبت کند؛ بدون تأیید وارد Sprint نمی‌شود.
- **ADR:** برای تصمیم‌های D1–D8 و هر تغییر معماری.
- **Evidence Folder:** `docs/evidence/v1.0/<phase>/` شامل لاگ تست، اسکرین‌شات، خروجی Benchmark.
- **Release Council:** تأیید نهایی GA با امضای Product/QA/Security.

---

## ۱۸. تصمیم‌های باز (نیازمند تأیید قبل از فاز ۱)

| ID | تصمیم | گزینهٔ توصیه‌شده | جایگزین |
| :--- | :--- | :--- | :--- |
| D1 | مرز v1.0 | پلتفرم (Core+PB+Cloud) | همه‌چیز شامل Commerce |
| D2 | رمزنگاری لایسنس | Ed25519 (قانون اساسی) | ECDSA P-256 (کد فعلی) |
| D3 | حداقل PHP | 8.2 (سازگاری cPanel) | 8.3 |
| D4 | تیم و زمان | ۴ FTE / ۶–۸ ماه برای v1.0 | ۳ FTE / ۹–۱۲ ماه |
| D5 | ساختار ریپو | حفظ ۴ ریپو + Meta-repo | Monorepo کامل |
| D6 | اولویت پرداخت Commerce | زرین‌پال → کارت‌به‌کارت → COD | زیبال/آیدی‌پی اول |
| D7 | ionCube | خرید لایسنس + Runner اختصاصی | تعویق به ۱٫۱ |
| D8 | مالکیت طراحی UI | طراحی اختصاصی Anti-Slop | قالب آماده |

---

## ۱۹. ۱۰ اقدام اول (دو هفتهٔ نخست)

1. تأیید D1–D5 در جلسهٔ Freeze.
2. اجرای V1-P0-T01 و اصلاح `tasks.md`ها.
3. راه‌اندازی MySQL/MariaDB/PostgreSQL در محیط توسعه و CI.
4. ثبت ADR رمزنگاری و شروع T03.
5. ایجاد Workflowهای CI برای Cloud/Pro/Commerce.
6. بستن شکاف‌های امنیتی سریع (CSP/postMessage/iframe).
7. افزودن وزیرمتن محلی و تست RTL.
8. طراحی فنی Installer + Backup (بدون کد) و بازبینی.
9. انتخاب و آماده‌سازی هاست cPanel پایلوت.
10. تشکیل تختهٔ Evidence و تعریف Sprint اول (فاز ۰ + شروع فاز ۱).

---

## ۲۰. تعریف «پایدار» برای v1.0

نسخهٔ ۱٫۰ وقتی پایدار است که:

1. یک کاربر غیرفنی بتواند روی cPanel نصب کند و سایت فارسی راه بیندازد.
2. یک ادمین بتواند CPT، فیلد، مدیا، منو، سئو و صفحه بسازد.
3. بکاپ/ری‌استور و ارتقا با یک کلیک/دستور و بدون از دست رفتن داده انجام شود.
4. API v1 با مستندات و تست امنیتی در دسترس باشد.
5. لایسنس و Release تجاری end-to-end کار کند و در برابر دستکاری مقاوم باشد.
6. همهٔ تست‌ها روی سه دیتابیس و همهٔ Checklistها سبز باشند.
7. هیچ باگ P0/P1 باز و هیچ تسک `[x]` بدون شاهد وجود نداشته باشد.

---

## پیوست A — نگاشت فاز به FR

| فاز | FRهای اصلی |
| :--- | :--- |
| ۰ | FR-COR-01/06، FR-PLG-04، NFR-COR-01/02، FR-PB-41 |
| ۱ | FR-OPS-01/02، FR-COR-02/04/05، FR-CPT-01/02، FR-CNT-01/02، FR-MED-01/02/03، FR-THM-01/02/03، FR-IRN-01/03 |
| ۲ | FR-API-01، FR-SEC-01، FR-COR-02/03 |
| ۳ | FR-PB-01 تا FR-PB-42، NFR-PB-01/02/03 |
| ۴ | FR-CLD-01 تا FR-CLD-21، NFR-CLD-01/02 |
| ۵ | SPEC-004 §1.1 و §1.2 |
| ۶ | SPEC-004 §2، FR-COR-06، FR-CPT-04 |
| ۷ | NFR-COR-01/02/03، اصل ۲۴ |

## پیوست B — نگاشت فاز به Checklist موجود

| Checklist | فاز مسئول |
| :--- | :--- |
| `001-novera-core/checklist.md` | ۰، ۱، ۲ |
| `002-page-builder/checklist.md` | ۳ |
| `003-novera-cloud-licensing/tasks.md` (Acceptance Gates) | ۴ |
| `005-stable-v1/checklist.md` | ۷A/۷B |
