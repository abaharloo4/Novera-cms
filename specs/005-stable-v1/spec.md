# SPEC-005: Novera CMS v1.0 — برنامه تثبیت و انتشار پایدار

**نوع:** برنامهٔ عرضی (Cross-Cutting Release Program) — پروژهٔ جدید محصولی نیست  
**وضعیت:** پیش‌نویس برای تأیید (Draft for Approval)  
**وابستگی:** [SPEC-001](../001-novera-core/spec.md)، [SPEC-002](../002-page-builder/spec.md)، [SPEC-003](../003-novera-cloud-licensing/spec.md)، [SPEC-004](../004-commercial-verticals/spec.md)  
**قانون اساسی:** [constitution.md](../../.specify/memory/constitution.md)  
**پلن اجرایی:** [plan.md](plan.md)  
**وظایف:** [tasks.md](tasks.md)  
**دروازه‌های پذیرش:** [checklist.md](checklist.md)

---

## ۱. هدف

تبدیل وضعیت فعلی (اسکلت Domain و ادعای تکمیل در `tasks.md`) به یک **نسخهٔ ۱٫۰ پایدار، نصب‌پذیر، ارتقاپذیر و قابل پشتیبانی** روی cPanel اشتراکی، بدون Node.js سمت سرور و با رعایت کامل ۲۴ اصل قانون اساسی.

«پایدار» در این سند یعنی:

1. همهٔ دروازه‌های `checklist.md` با شاهد قابل بازتولید سبز باشند.
2. هیچ تسک `[x]` بدون کد، تست و شاهد پذیرش وجود نداشته باشد.
3. نصب تازه، بکاپ/ری‌استور، ارتقا و بازگشت (Rollback) روی محیط واقعی cPanel آزمایش شده باشد.
4. رفتار امنیتی، مالی، زمانی و فارسی‌سازی با تست خودکار محافظت شود.

---

## ۲. تعریف نسخه‌ها و مرز دامنه

| نسخه | دامنه | شرط انتشار |
| :--- | :--- | :--- |
| **v1.0.0 — Platform Stable** | Novera Core + Page Builder Free + Cloud Licensing/Release API + Installer/Backup/Updater + API v1 | عبور از فازهای ۰ تا ۴ و ۷A |
| **v1.1.0 — Commercial** | Builder Pro + Corporate/Portfolio | عبور از فاز ۵ و ۷B |
| **v1.2.0 — Commerce** | Novera Commerce (4B.1–4B.3) | عبور از فاز ۶ و ۷B |
| **v1.x.y — Patch** | رفع باگ/امنیت، بدون تغییر Schema ناسازگار | طبق خط‌مشی انتشار |

**توصیهٔ قطعی:** نسخهٔ ۱٫۰ پایدار **پلتفرم** باشد، نه کل برنامه با Commerce. انتشار زودهنگام پلتفرم، ریسک را به‌شدت کم می‌کند و Commerce می‌تواند به‌عنوان ۱٫۲ منتشر شود. اگر ذی‌نفع می‌خواهد «همه‌چیز در ۱٫۰» باشد، زمان‌بندی به ۱۲ تا ۱۵ ماه افزایش می‌یابد (بخش ۱۲ پلن).

---

## ۳. دامنه

### در دامنه
- تکمیل شکاف‌های Spec ↔ Code در هر چهار زیرپروژه.
- Installer وب، Backup/Restore، Updater امضاشده، Scheduler/Cron، Health.
- API v1 کامل با Sanctum، OpenAPI، Webhook و Idempotency.
- تکمیل Page Builder Free تا سطح قابل انتشار (بلوک‌ها، ویرایشگر، کامپایلر، کش).
- Cloud HTTP API، صدور/ابطال لایسنس، Release Server، پایتون ionCube.
- یکپارچه‌سازی end-to-end لایسنس با `license-guard`.
- CI ماتریسی MySQL/MariaDB/PostgreSQL و بسته‌بندی Release ZIP.
- مستندات ادمین، توسعه‌دهنده، Plugin SDK و راهنمای ارتقا.
- پایلوت واقعی روی cPanel (هر دو حالت `public/` و `public_html/`).

### خارج از دامنه (برای جلوگیری از Scope Creep)
- فروشگاه چندگانه (Multi-Store) — فقط آمادگی معماری حفظ می‌شود.
- اپلیکیشن موبایل بومی.
- Marketplace عمومی افزونه‌ها.
- جایگزینی Redis/Supervisor به‌عنوان پیش‌نیاز.
- بازطراحی برند/UI فراتر از رفع Anti-Slop و WCAG AA.
- مهاجرت از ionCube به راه‌حل دیگر (تصمیم D7).

---

## ۴. الزامات کارکردی برنامهٔ تثبیت (`FR-V1`)

- **FR-V1-01 — صداقت Traceability:** هر تسک `[x]` باید به کد، تست و شاهد پذیرش متصل باشد؛ در غیر این صورت به `[ ]` برگردانده می‌شود. ماتریس FR ↔ Task ↔ Test ساخته می‌شود.
- **FR-V1-02 — نصب و راه‌اندازی:** نصب تازه روی cPanel در هر دو ساختار Webroot و در کمتر از ۵ دقیقه، با قفل دائمی Installer.
- **FR-V1-03 — چرخهٔ عمر داده:** Backup منطقی + Restore کامل + بکاپ اجباری پیش از مهاجرت + Rollback قابل آزمون.
- **FR-V1-04 — زمان‌بندی:** انتشار زمان‌بندی‌شده، Outbox، پاک‌سازی کش، تازه‌سازی لایسنس و بکاپ فقط با `Cron + Database Queue` کار کنند.
- **FR-V1-05 — API v1:** احراز هویت توکنی، Abilities ∩ Permissions، RFC 7807، صفحه‌بندی، Idempotency، Webhook امضاشده و OpenAPI 3.1.
- **FR-V1-06 — Page Builder:** همهٔ بلوک‌های Free، ویرایشگر کامل (Drag/Drop، Layers، Inspector، Undo/Redo، Autosave، Revision، Quality Checker)، کامپایل امن و کارا.
- **FR-V1-07 — لایسنس:** صدور، فعال‌سازی، تمدید، ابطال، Domain Binding، Staging Allowlist، Grace ۱۴ روزه و تأیید مستقل امضا در پلاگین.
- **FR-V1-08 — کیفیت:** تست روی MySQL 8.0، MariaDB LTS و PostgreSQL 14+؛ PHPStan Level 6؛ Pint؛ Architecture Tests؛ پوشش تست حداقلی.
- **FR-V1-09 — امنیت:** CSP به‌ازای Surface، SSRF، XSS، CSRF، Upload، Sudo Mode، Emergency Mode و تست‌های خودکار با شاهد.
- **FR-V1-10 — فارسی و RTL:** فونت وزیرمتن محلی، بدون CDN، بدون `letter-spacing` فارسی، Logical Properties، تاریخ جلالی و نرمال‌سازی.
- **FR-V1-11 — ارتقا:** ارتقای نسخهٔ N به N+1 با بکاپ، بررسی امضا/Checksum، Maintenance Mode و Rollback.
- **FR-V1-12 — عرضهٔ تجاری:** هر پلاگین تجاری مستقل از Core، با ionCube، امضای Release و تست Tamper، روی Core دست‌نخورده اجرا شود.

---

## ۵. الزامات غیرکارکردی

- **NFR-V1-01:** صفر Node.js روی سرور مقصد؛ همهٔ `vendor/` و `public/build/` در ZIP.
- **NFR-V1-02:** نصب < ۵ دقیقه؛ صفحهٔ اصلی با کش گرم صفر کوئری.
- **NFR-V1-03:** ویرایش ۵۰۰ نود < ۱۰۰ms؛ کامپایل انتشار < ۲s؛ بار اولیهٔ ویرایشگر < ۳s.
- **NFR-V1-04:** تأیید/تازه‌سازی لایسنس p95 < ۱۵۰ms (Cloud).
- **NFR-V1-05:** WCAG AA، Keyboard Navigation، Touch Target مناسب، Mobile-first.
- **NFR-V1-06:** هیچ راز، کلید خصوصی یا `.env` واقعی در Git و ZIP نباشد.
- **NFR-V1-07:** همهٔ Timestampها UTC؛ نمایش جلالی در `Asia/Tehran`.
- **NFR-V1-08:** هیچ `float` در `Money`/قیمت/مالیات؛ `Decimal` با مقیاس ثابت.

---

## ۶. معیارهای موفقیت

1. ۱۰۰٪ دروازه‌های `checklist.md` سبز با لینک شاهد.
2. صفر باگ P0/P1 باز در زمان GA.
3. نصب، بکاپ/ری‌استور و ارتقا روی cPanel واقعی حداقل دو بار تکرارپذیر.
4. ماتریس تست روی سه موتور دیتابیس سبز.
5. تست Tamper لایسنس: دستکاری `LicenseClient` سبب باز شدن پلاگین نشود.
6. عبور از Audit امنیتی با شاهد فایل/خط و Trace کامل Source-to-Sink.
7. تأیید فارسی‌سازی و RTL توسط بازبینی انسانی + تست خودکار.

---

## ۷. مفروضات

- تیم مرجع: ۲ بک‌اند Laravel، ۱ فرانت‌اند React/TS، ۱ QA/DevOps (۴ FTE) + طراحی/محصول پاره‌وقت.
- دسترسی به یک هاست cPanel آزمایشی با PHP 8.2/8.3 و MySQL/MariaDB.
- خرید/فعال‌سازی لایسنس ionCube برای CI و بیلد.
- دسترسی به Sandbox درگاه‌های پرداخت و پنل SMS برای فاز Commerce.
- تصمیم‌های باز بخش ۱۳ پلن قبل از فاز ۱ نهایی شوند.

---

## ۸. تصویب

این Spec تا زمانی که تصمیم‌های D1 تا D8 (بخش ۱۳ پلن) تأیید نشوند `Draft` است. پس از تأیید، وضعیت به `Approved` تغییر می‌کند و `tasks.md` مبنای اجرا قرار می‌گیرد.
