# CHECKLIST-005: دروازه‌های پذیرش و انتشار Novera CMS v1.0

**Spec:** [spec.md](spec.md)  
**Plan:** [plan.md](plan.md)  
**Tasks:** [tasks.md](tasks.md)

> هیچ فازی «تمام‌شده» اعلام نمی‌شود تا همهٔ آیتم‌های دروازهٔ آن با **شاهد قابل بازتولید** سبز نشوند. شاهد = لینک تست CI، لاگ، اسکرین‌شات، یا مسیر فایل در `docs/evidence/`.

---

## G0 — دروازهٔ تثبیت پایه

- [ ] همهٔ `[x]`های نادرست در `001/tasks.md`، `002/tasks.md` و `003/tasks.md` اصلاح شده‌اند.
- [ ] ماتریس Traceability کامل است و هیچ FR بدون Task/Test نیست.
- [ ] ADR رمزنگاری ثبت شده و Spec/Code هم‌ترازند (Ed25519 یا ECDSA مصوب).
- [ ] `migrate:fresh --seed` روی MySQL 8.0، MariaDB LTS و PostgreSQL 14+ سبز است.
- [ ] Architecture Test وجود `float` در مسیرهای مالی را رد می‌کند.
- [ ] CSP، `postMessage` و iframe sandbox بدون `*` و `unsafe-inline` ناخواسته هستند.
- [ ] وزیرمتن به‌صورت WOFF2 محلی بارگذاری می‌شود؛ صفر CDN.
- [ ] CI برای هر چهار ریپو فعال است.
- [ ] هیچ راز واقعی در Git نیست (Secret Scan سبز).
- [ ] دامنهٔ v1.0 و تصمیم‌های D1–D8 تأیید و ثبت شده‌اند.

**شاهد:** `docs/evidence/v1.0/g0/`

---

## G1 — دروازهٔ عملیات Core

### نصب
- [ ] نصب تازه در `public/` در < ۵ دقیقه.
- [ ] نصب تازه در `public_html/` در < ۵ دقیقه.
- [ ] Installer پس از موفقیت به‌طور دائمی قفل می‌شود.
- [ ] تلاش نصب مجدد مسدود و Audit می‌شود.
- [ ] `.htaccess` دسترسی به `.env`، `vendor/`، `storage/` و `app/` را می‌بندد.
- [ ] Release ZIP بدون Node.js روی هاست اجرا می‌شود.

### داده
- [ ] Backup شامل DB، Media و Extensions است.
- [ ] Restore روی Instance تازه، همهٔ محتوا/تنظیمات را برمی‌گرداند.
- [ ] Update بدون Backup معتبر متوقف می‌شود.
- [ ] Rollback پس از Update ناموفق کار می‌کند.
- [ ] Migrationها برگشت‌پذیر و Backup-safe هستند.

### زمان‌بندی
- [ ] انتشار زمان‌بندی‌شده با `schedule:run` انجام می‌شود.
- [ ] Outbox، پاک‌سازی کش، تازه‌سازی لایسنس و بکاپ با Cron کار می‌کنند.
- [ ] `QUEUE_CONNECTION=database` بدون Worker پایدار کار می‌کند.
- [ ] Cron Heartbeat در `/health` دیده می‌شود.

### ادمین
- [ ] مدیر می‌تواند کاربر/نقش/مجوز بسازد؛ Super Admin حذف نمی‌شود.
- [ ] تنظیمات Typed با Secrets Masked کار می‌کند.
- [ ] Audit Log با DIFF و فیلتر قابل مشاهده است.
- [ ] CPT + فیلد سفارشی از ادمین ساخته می‌شود و در Frontend/Sitemap/DataSource ظاهر می‌شود.
- [ ] Media Library با Usage Tracking و حذف محافظت‌شده کار می‌کند.
- [ ] منو، Taxonomy، Redirect و 404 Log کار می‌کنند.
- [ ] Customizer توکن/فونت/رنگ را تغییر می‌دهد و Preview/Publish دارد.
- [ ] Default Theme صفحات Home/Archive/Single/Page/Search/404 را رندر می‌کند.

**شاهد:** `docs/evidence/v1.0/g1/` + ویدئوی نصب.

---

## G2 — دروازهٔ API و امنیت

- [ ] همهٔ Endpointها Sanctum + Ability ∩ Permission دارند.
- [ ] RFC 7807 برای همهٔ خطاها اعمال می‌شود.
- [ ] Pagination (Cursor/Offset) یکدست است.
- [ ] Idempotency-Key با TTL و Replay امن کار می‌کند.
- [ ] Webhook با HMAC-SHA256، Retry و Replay Protection کار می‌کند.
- [ ] OpenAPI 3.1 تولید و قابل اجرا است.
- [ ] Sudo Mode برای تغییرات حساس اجباری است.
- [ ] TOTP 2FA قابل فعال‌سازی و بازیابی است.
- [ ] Emergency Mode توکن/سشن را ابطال و API را متوقف می‌کند.
- [ ] تست‌های XSS/CSRF/SSRF/Open Redirect/Upload در CI سبزند.
- [ ] SSRF مسیرهای loopback/private/metadata را مسدود می‌کند.
- [ ] CSP هر Surface جدا و بدون `unsafe-inline` ناخواسته است.
- [ ] همهٔ Mutations حساس Audit می‌شوند.

**شاهد:** `docs/evidence/v1.0/g2/` + گزارش امنیتی.

---

## G3 — دروازهٔ Page Builder

### مدل و رندر
- [ ] `schema_version: 1` با `bindings` و `conditions` سازگار است.
- [ ] Migration نسخهٔ بلوک بدون داده‌گمشدگی انجام می‌شود.
- [ ] بلوک پلاگین غیرفعال به Placeholder امن تبدیل می‌شود (نه ۵۰۰).
- [ ] Frontend فقط HTML/CSS کامپایل‌شده می‌گیرد؛ JSON خام پارس نمی‌شود.
- [ ] کش با Publish/Token/Entity Invalidate می‌شود.

### ویرایشگر
- [ ] iframe بدون نشتی CSS/JS از پنل ادمین.
- [ ] ۵۰ بار Undo/Redo به وضعیت اولیه برمی‌گردد.
- [ ] Autosave با تأخیر ≤ ۱۰s بازیابی می‌شود و Published را تغییر نمی‌دهد.
- [ ] Drag/Drop روی ۵۰۰ نود < ۱۰۰ms.
- [ ] Publish/Compile روی ۵۰۰ نود < ۲s.
- [ ] Error Boundary یک بلوک خراب را ایزوله می‌کند.
- [ ] Layers، Multi-select، Copy/Paste Style و Duplicate کار می‌کنند.
- [ ] Quality Checker Alt/Contrast/Heading/Link را گزارش می‌دهد.
- [ ] Plugin Host یک Inspector Addon و Block سفارشی را بدون بیلد Core سوار می‌کند.

### امنیت و فارسی
- [ ] XSS (`onerror`، `javascript:`، SVG مخرب) سمت سرور حذف می‌شود.
- [ ] بدون `builder.raw_code` حتی با API مستقیم نمی‌توان کد خام تزریق کرد.
- [ ] Persian: صفر `letter-spacing`، line-height ≥ ۱٫۶، Logical Properties.
- [ ] RTL/LTR در هر سه Breakpoint سالم است.

**شاهد:** `docs/evidence/v1.0/g3/` + Benchmark.

---

## G4 — دروازهٔ Cloud و لایسنس

- [ ] فعال‌سازی روی `localhost`/`staging.*`/`dev.*` بدون مصرف Seat.
- [ ] Domain Binding نسبت به `www.` و Protocol بی‌تفاوت است.
- [ ] توکن با کلید خصوصی امضا و با کلید عمومی پلاگین تأیید می‌شود.
- [ ] `key_id` و Rotation بدون قطع سرویس کار می‌کند.
- [ ] Grace ۱۴ روزه در قطعی Cloud، امکانات را حفظ می‌کند.
- [ ] Expired/Revoked فقط Update و Pro Editing را می‌بندد؛ Frontend زنده می‌ماند.
- [ ] دستکاری `LicenseClient` در Core پلاگین ionCube را باز نمی‌کند (Tamper Test).
- [ ] Release Manifest شامل version/min_core/sha256/signature/changelog است.
- [ ] Download URL زمان‌دار و مبتنی بر Entitlement است.
- [ ] CI یک ZIP معتبر ionCube برای PHP 8.2/8.3 می‌سازد.
- [ ] ZIP روی cPanel نصب و فعال می‌شود.
- [ ] p95 تأیید/تازه‌سازی < ۱۵۰ms.
- [ ] کلید خصوصی در Git/`.env` ساده نیست.

**شاهد:** `docs/evidence/v1.0/g4/` + گزارش Tamper.

---

## G7A — دروازهٔ انتشار v1.0.0

- [ ] RC1 و RC2 بدون باگ P0/P1.
- [ ] همهٔ Checklistهای ۰۰۱، ۰۰۲، ۰۰۳ و ۰۰۵ سبز.
- [ ] رگرسیون کامل روی MySQL/MariaDB/PostgreSQL.
- [ ] Audit امنیتی با شاهد فایل/خط و Trace Source-to-Sink.
- [ ] کارایی: نصب < ۵ دقیقه، صفحهٔ گرم صفر کوئری، Editor < ۳s.
- [ ] WCAG AA + Keyboard + Touch Target تأیید شده.
- [ ] RTL/جلالی/نرمال‌سازی تأیید شده.
- [ ] مستندات Admin/Dev/Plugin SDK/Upgrade کامل است.
- [ ] ZIP نهایی + SHA-256 + Signature تولید شده.
- [ ] ارتقا از نسخهٔ قبلی با Backup/Rollback آزمایش شده.
- [ ] پایلوت cPanel #2 در هر دو Webroot موفق است.
- [ ] Release Notes و Known Issues منتشر شده.
- [ ] تگ `v1.0.0` و Playbook پشتیبانی آماده است.

**شاهد:** `docs/evidence/v1.0/ga/` + امضای Release Council.

---

## G5 — دروازهٔ Builder Pro (v1.1)

- [ ] پلاگین مستقل نصب/فعال/غیرفعال می‌شود.
- [ ] Theme Builder برای Header/Footer/Single/Archive/Search/404 کار می‌کند.
- [ ] Display Conditions سمت سرور ارزیابی می‌شوند و HTML مخفی نشت نمی‌کند.
- [ ] Dynamic Tags و Loop Grid با Jalali/CPT/User کار می‌کنند.
- [ ] Popup با Trigger و Frequency Cap کار می‌کند.
- [ ] Form با SMS/Email/Webhook و Anti-Spam کار می‌کند.
- [ ] Reusable Components + Slot Overrides کار می‌کنند.
- [ ] Custom CSS سانیتایز و Scoped است.
- [ ] Locked Regions/Client-Safe/RBAC سمت سرور اعمال می‌شوند.
- [ ] Revision Diff/Heartbeat/Private Preview کار می‌کنند.
- [ ] Import/Export امضاشده است.
- [ ] Tamper + ionCube + cPanel سبز است.

---

## G6 — دروازهٔ Commerce (v1.2)

- [ ] Catalog/Variant/Attribute/Media/SEO کامل است.
- [ ] قیمت و مالیات با `Money`/`Decimal` و صفر Float است.
- [ ] Reservation اتمیک است و Oversell در تست هم‌زمانی صفر است.
- [ ] Cart مهمان/عضو با Persistence کار می‌کند.
- [ ] Checkout با آدرس/ارسال/پرداخت کامل است.
- [ ] Order State Machine با Guard و Transition مجاز کار می‌کند.
- [ ] پرداخت‌ها با Sandbox و Callback و Idempotency کار می‌کنند.
- [ ] Shipping Providers کار می‌کنند.
- [ ] SMS/OTP با Rate Limit کار می‌کند.
- [ ] Invoice Sequence بدون شکاف و Ledger فقط‌افزودنی است.
- [ ] Commerce Blocks در Builder کار می‌کنند.
- [ ] Reports دقیق هستند.
- [ ] WooCommerce Importer با SEO 301 کار می‌کند.
- [ ] Moadian Adapter تست شده است.
- [ ] Load/Concurrency/Security سبز است.
- [ ] خرید واقعی Sandbox end-to-end موفق است.

---

## G7B — دروازهٔ انتشار تجاری (v1.1/v1.2)

- [ ] RC محصولات تجاری بدون P0/P1.
- [ ] رگرسیون + Tamper + License E2E سبز.
- [ ] Audit امنیتی محصولات سبز.
- [ ] پایلوت cPanel تجاری موفق.
- [ ] مستندات مشتری/نصب کامل.
- [ ] بسته‌بندی/امضا/Changelog آماده.
- [ ] تگ `v1.1.0` و `v1.2.0` منتشر شده.

---

## امضای نهایی

| نقش | نام | تاریخ | امضا |
| :--- | :--- | :--- | :--- |
| Product Owner | | | |
| Tech Lead | | | |
| QA Lead | | | |
| Security Reviewer | | | |

> بدون چهار امضا، هیچ نسخه‌ای GA نمی‌شود.
