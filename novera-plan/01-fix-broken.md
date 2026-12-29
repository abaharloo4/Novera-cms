# گام ۱ — رفع خرابی‌های فعلی

هدف: پایه‌ی سالم. تا این گام تمام نشده، چیز جدید نساز.

## 1.1 انتشار نسخه‌ی قبلی را منتشر می‌کند **[تست‌شده]** — فوری
- مسیر: `novera-core/app/PageBuilder/Actions/DocumentService.php`
- علت: `saveDraft()` نمونه‌ی قفل‌شده‌ی دیگری را آپدیت می‌کند و `publish()` هنوز `active_revision_id` قدیمی را دارد.
- کار: اول `publish()` سند را `refresh` کند؛ بهتر: کل publish در یک transaction با `lockForUpdate`.
- تمام وقتی: تست «POST publish با document جدید → HTML عمومی همان را دارد» سبز باشد (اولین انتشار و انتشار دوم).

## 1.2 مخزن عمومی است **[تست‌شده]**
- کار: مخزن `abaharloo4/Novera-cms` را private کن. کلید خصوصی یا `.env` در آن پیدا نکردم، ولی کد محصول پولی و لایسنس آن باز است.

## 1.3 نصب **[تست‌شده]**
- مسیر: `novera-core/app/Ops/Http/Controllers/InstallerController.php`، `app/Ops/Actions/EnvWriter.php`، `public/index.php`
- کار: `APP_KEY` خالی قبل از بوت middlewareها ساخته شود؛ فایل sqlite اگر نیست ساخته شود؛ بعد از نصب یک صفحه‌ی خانه‌ی اولیه ساخته شود (الان `/` = 404).
- تمام وقتی: از کپی تمیز، فقط با مرورگر: `/installer` → نصب → `/` و `/admin` هر دو 200.

## 1.4 اسکریپت انتشار **[تست‌شده]**
- مسیر: `novera-core/deploy/scripts/build-release.sh`
- کار: پوشه‌های `storage/framework/*` و `bootstrap/cache` بعد از rsync ساخته شوند؛ `npm ci` کامل (Vite در devDependencies است)؛ حذف `|| echo "Vite build skipped"`؛ اگر `public/build/manifest.json` نبود اسکریپت fail شود.
- تمام وقتی: zip ساخته شود و شامل `vendor/` و `public/build/` باشد.

## 1.5 دکمه‌های افزونه و تم **[تست‌شده با PHPStan]**
- مسیر: `novera-core/app/Filament/Resources/Plugins/Pages/ManagePlugins.php`، `Themes/Pages/ManageThemes.php` (خط 65)
- علت: `SudoManager::confirm()` وجود ندارد (متدها: grant, has, revoke, require).
- تمام وقتی: تست Livewire برای آپلود zip افزونه و تم سبز باشد و PHPStan خطا ندهد.

## 1.6 بکاپ **[تست‌شده]**
- مسیر: `novera-core/app/Ops/Actions/BackupManager.php`
- علت: بکاپ‌های قبلی داخل بکاپ جدید می‌روند (حجم در اجرای دوم تقریباً دو برابر شد)؛ `extensions.json` خالی است چون دنبال `manifest.json` می‌گردد، نه `plugin.json`/`theme.json`.
- کار: exclude درست `./backups`؛ خود فایل‌های افزونه و تم هم داخل بکاپ بروند.
- تمام وقتی: دو بکاپ پشت‌سرهم تقریباً هم‌حجم باشند و افزونه‌ها در آن باشند.

## 1.7 `boot()` افزونه‌ها دو بار اجرا می‌شود **[تست‌شده]**
- مسیر: `novera-core/app/Plugins/PluginBootstrapper.php`
- کار: فراخوانی دستی `boot` حذف شود؛ providerها در `register()` سرویس `PluginsServiceProvider` ثبت شوند تا Laravel خودش یک بار boot کند.
- تمام وقتی: تست شمارنده عدد 1 بدهد.

## 1.8 تست‌ها و ابزارها **[تست‌شده]**
- core: ۴ تست هنوز کاربر و محتوای دمو انتظار دارند (بعد از جدا شدن `DemoSeeder`). داده را خود تست بسازد.
- Pint: `InstallerController.php` و `novera-cloud/tests/Feature/PortalAuthAndCheckoutFlowTest.php`.
- PHPStan: `novera-cloud` `MakeAdminCommand.php:56`.
- `novera-cloud/vite.config.js`: فونت از bunny دانلود می‌شود و build بدون اینترنت fail می‌کند؛ فونت محلی شود.

## 1.9 CI **[از کد]**
- مسیر: `.github/workflows/ci.yml` (جدید، در ریشه)
- علت: workflowها داخل زیرپوشه‌ها هستند و GitHub اجرایشان نمی‌کند.
- کار: برای core، cloud، builder-pro، commerce: composer، ساخت `.env` و `APP_KEY`، `npm ci && npm run build`، Pint، PHPStan، Pest؛ core روی MySQL و PostgreSQL هم.
- تمام وقتی: اولین اجرای GitHub سبز باشد.
