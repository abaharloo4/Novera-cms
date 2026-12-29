# گام ۲ — تکمیل هسته

مبنا: SPEC-001، 011، 019، 022، 023، 025.

## دسترسی و مدیریت
### 2.1 مدیریت نقش‌ها در پنل (FR-COR-10..14) **[از کد]**
- مسیر: `novera-core/app/Filament/Resources/Roles/` (جدید)، `app/Core/Models/Role.php`
- تمام وقتی: ساخت نقش و انتخاب permission از پنل؛ Super Admin و نقش در حال استفاده حذف نشوند.
### 2.2 امنیت ورود ادمین (FR-COR-70,71) **[بررسی]**
- مسیر: `app/Providers/Filament/AdminPanelProvider.php`، `app/Localization/Domain/Totp.php`
- کار: محدودیت تلاش، TOTP در ورود پنل (در API هست)، لاگ ورود و «خروج از همه».
### 2.3 تنظیمات نوع‌دار و Secret رمزنگاری‌شده (FR-COR-20,21) **[بررسی]**
- مسیر: `app/Filament/Resources/Settings/`، مدل تنظیمات در `app/Core/Models/`
- تمام وقتی: فرم از schema ساخته شود؛ Secret در دیتابیس رمز و در UI ماسک باشد. همین موتور برای تنظیمات افزونه در 3.6 استفاده می‌شود.

## محتوا و رسانه
### 2.4 فرم‌ساز (FR-FRM-01,02,04) **[از کد: ماژولی نیست]**
- مسیر: `app/Forms/` (جدید)، migration جدید، `app/Filament/Resources/Forms/` (جدید)
- کار: فیلدها، اعتبارسنجی سرور، Honeypot و throttle، ثبت پاسخ، CSV، اعلان مدیر. بلاک رایگان `form`؛ `pro.form` هم به همین وصل شود.
- تمام وقتی: فرم روی صفحه‌ی منتشرشده ارسال و در پنل دیده شود.
### 2.5 دیدگاه‌ها (FR-CNT-06) **[از کد: مدلی نیست]**
- مسیر: `app/Content/Models/Comment.php` (جدید)، `extensions/themes/novera-default/views/storefront/single.blade.php`
- فاز ۲ برای نظر محصول از همین استفاده می‌کند؛ polymorphic بساز.
### 2.6 انتشار زمان‌بندی‌شده، revision و بازگردانی نوشته (FR-CNT-03,04) **[بررسی]**
- مسیر: `app/Content/Actions/EntryManager.php`، `app/Filament/Resources/Entries/`
### 2.7 کتابخانه‌ی رسانه (FR-MED-01..04) **[بررسی]**
- مسیر: `app/Media/`
- کار: پوشه و جست‌وجو، Sanitize SVG، ابعاد ریسپانسیو و WebP.

## اعلان و صف (پایه‌ی کامرس)
### 2.8 قرارداد اعلان (SPEC-019) **[از کد: ماژولی نیست]**
- مسیر: `app/Notifications/` (جدید)
- کار: قرارداد کانال و provider، کانال ایمیل و پنل، ارسال از Outbox با retry و لاگ. درگاه پیامک و OTP ورود در افزونه‌ها می‌آید؛ اینجا فقط نقطه‌ی اتصال.
### 2.9 اجرای بدون worker (FR-OPS-02,03) **[بررسی]**
- مسیر: `routes/console.php`
- کار: صف دیتابیس از `schedule:run` خالی شود؛ heartbeat زمان‌بند؛ لیست job ناموفق.

## عملیات
### 2.10 صفحه‌ی بکاپ و Restore در پنل (FR-BKP-01..04)
- مسیر: `app/Ops/Actions/BackupManager.php`، `RestoreManager.php`، `app/Filament/Pages/Backups.php` (جدید)
- کار: زمان‌بندی، Retention، رمزنگاری، دانلود. **[از کد]** بکاپ به `exec`، `mysqldump` و `tar` وابسته است که روی خیلی از هاست‌های اشتراکی بسته‌اند؛ مسیر جایگزین PHP بساز.
- تمام وقتی: بکاپ نصب A روی نصب خالی B برگردد (MySQL).
### 2.11 آپدیت‌کننده (SPEC-022) **[از کد: وجود ندارد]**
- مسیر: `app/Ops/Actions/UpdateManager.php` (جدید)
- کار: آپلود بسته → امضا و hash → فضای دیسک → بکاپ → maintenance → فایل‌ها و migrate → health → خروج؛ خطا = Rollback.
- تمام وقتی: migration عمداً خراب، سایت را با داده‌ی سالم برگرداند.
### 2.12 صفحه‌ی سلامت، لاگ سیستم، maintenance (FR-HLT-01..05) **[بررسی]**
- مسیر: `app/Ops/Actions/HealthChecker.php`، `EmergencyMode.php`، `app/Filament/Pages/` 
- کار: نمایش در پنل، محافظت `/health` با توکن، maintenance با bypass.
### 2.13 بازبینی امنیتی (SPEC-023)
- کار: rate limit، آپلود، CSP، `composer audit`؛ ادمین از `ui-avatars.com` خارجی استفاده نکند **[تست‌شده]**.
