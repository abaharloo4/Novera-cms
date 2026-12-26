# SPEC-017: Plugin System
Priority: M (هسته) / V2 (Marketplace) | Depends: 001, 021 | Module: `PluginManager`

## 1. هدف
افزونه‌پذیری بدون دست‌کاری Core: درگاه، پیامک، ارسال، Block، گزارش، جست‌وجو، کانال اعلان و ... با چرخه عمر کامل و امنیت مبتنی بر اعتماد + Capability (D-05).

## 2. Manifest
FR-PLG-01 [M] `plugin.json`: ID یکتا (`vendor/name`)، نام، نسخه (SemVer)، نویسنده، توضیح، حداقل/حداکثر Core، وابستگی‌ها (افزونه/ماژول/PHP Ext)، **Capabilities**، Providers، Routes، Migrations، Settings Schema، Hooks مجاز، لایسنس، امضا.

## 3. چرخه عمر
FR-PLG-10 [M] مراحل: Discovery ← Validation ← Dependency Check ← Installation (Migration) ← Activation ← Registration ← Deactivation ← Uninstallation.
FR-PLG-11 [M] **حذف پیش‌فرض داده افزونه را حذف نمی‌کند**؛ گزینه صریح «حذف همراه داده».
FR-PLG-12 [M] نصب از ZIP/Repository؛ اعتبارسنجی امضا و Hash؛ **هشدار امنیتی برای افزونه ناشناخته/امضا‌نشده**.
FR-PLG-13 [M] به‌روزرسانی افزونه با Backup خودکار Migration/داده و Rollback.
FR-PLG-14 [M] نمایش خطا/لاگ هر افزونه؛ **Error Isolation**: خطای Hook افزونه ثبت می‌شود و Core را نمی‌شکند؛ پس از N خطای Fatal متوالی غیرفعال‌سازی خودکار با اعلان.
FR-PLG-15 [M] مدیریت وابستگی: نصب خودکار/هشدار، جلوگیری از غیرفعال‌سازی وابستگی فعال.

## 4. Capability و Registry
FR-PLG-20 [M] **نقاط ثبت (Extension Points)**: Payment Gateway، SMS/Email Provider، Shipping Provider، Installment Provider، Tax Authority Provider، Search Provider، Block، Block Category، Template، Report، Widget داشبورد، Notification Channel، Product Type، Admin Navigation، Settings Page، API Route/Scope، Webhook Event، Importer.
FR-PLG-21 [M] Capability اعلام‌شده در Registry **Enforce** می‌شود: افزونه‌ای که `payments.gateway` اعلام نکرده نمی‌تواند درگاه ثبت کند.
FR-PLG-22 [M] **Hook System**: Action و Filter با قرارداد/Payload نسخه‌دار؛ اولویت؛ مدیریت خطا؛ لیست Hook در مستندات خودکار.
FR-PLG-23 [M] Permissionهای افزونه هنگام فعال‌سازی ثبت می‌شوند (SPEC-001).
FR-PLG-24 [M] **Settings Schema → UI خودکار** (فرم، اعتبارسنجی، Secret رمزنگاری‌شده).
FR-PLG-25 [M] Migrationهای افزونه با Namespace/پیشوند جدول؛ سازگار با MySQL/PostgreSQL (Test در Harness).

## 5. لایسنس و Marketplace
FR-PLG-30 [V2] **لایسنس و فعال‌سازی** افزونه پولی (Provider لایسنس؛ حالت آفلاین با کلید امضاشده)؛ فقدان لایسنس = قفل به‌روزرسانی/قابلیت‌های Pro نه خرابی سایت.
FR-PLG-31 [V2] به‌روزرسانی از مخزن (Novera Cloud اختیاری یا مخزن سفارشی).
FR-PLG-32 [V3] Marketplace: جست‌وجو، نصب یک‌کلیک، امتیاز و نظر، فروش.

## 6. توسعه‌دهنده
FR-PLG-40 [M] CLI: `make:plugin`، `make:block`، `make:gateway`، `make:sms-provider`، `make:shipping-provider` با Scaffold.
FR-PLG-41 [M] **Test Harness** برای افزونه (Fake Registry، Contract Test درگاه/Provider).
FR-PLG-42 [M] مستندات خودکار Hookها، Eventها، Extension Pointها و Contractها.
FR-PLG-43 [M] Contractهای پایدار با Versioning؛ شکست Contract فقط با Major.

## 7. قوانین
- BR-PLG-01 افزونه به جدول Core مستقیم نمی‌نویسد؛ فقط از طریق Application Service/Contract.
- BR-PLG-02 افزونه نمی‌تواند Permission سیستم را بدون اعلام تغییر دهد (Audit).
- BR-PLG-03 Hook ناهمگام از Outbox/Queue استفاده می‌کند؛ Hook همگام زمان محدود دارد.
- BR-PLG-04 افزونه PHP کد اجرایی کامل است؛ UI این را صریح می‌گوید.

## 8. داده
`plugins`، `plugin_settings`، `plugin_migrations`، `plugin_licenses`، `plugin_errors`، `extension_registry`(Cache).

## 9. معیار پذیرش
- افزونه درگاه نمونه فقط با `make:gateway` + پیاده‌سازی Interface، نصب و در Checkout ظاهر می‌شود.
- Exception در Hook افزونه سفارش را نمی‌شکند و در لاگ افزونه ثبت می‌شود.
- افزونه بدون Capability مربوط، ثبت Provider را رد می‌کند.
- حذف افزونه داده را نگه می‌دارد؛ نصب مجدد داده را بازیابی می‌کند.
