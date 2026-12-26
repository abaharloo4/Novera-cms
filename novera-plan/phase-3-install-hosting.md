# فاز ۳ — نصب و اجرا روی هاست
هدف: آپلود zip، باز کردن `/installer`، ورود به پنل.

## 3.1 خطای 500 نصب‌کننده [تست‌شده]
- مسیر: `.env.example`، `config/session.php`، `config/cache.php`، `bootstrap/app.php`
- مشکل: `SESSION_DRIVER=database` و جدول `sessions` هنوز وجود ندارد.
- اصلاح: پیش‌فرض `SESSION_DRIVER=file` و `CACHE_STORE=file`؛ اگر `APP_KEY` خالی است نصب‌کننده بسازد.
- تست: نسخه‌ی تازه بدون دیتابیس → `/installer` برابر 200.

## 3.2 نوشتن تنظیمات دیتابیس [از کد؛ الگو تست‌شده]
- مسیر: `app/Ops/Actions/EnvWriter.php` (جدید)، `InstallerController.php`، `app/Console/Commands/InstallCommand.php`
- مشکل: خطوط `DB_*` کامنت‌اند و جایگزین نمی‌شوند.
- یک کلاس مشترک: خط کامنت‌شده را هم پیدا کند و مقدار دارای فاصله یا `#` را درست quote کند. ورودی دارای newline رد شود.

## 3.3 اتصال جدید در همان درخواست [از کد]
- مسیر: `InstallerController::store`
- قبل از `migrate`: اتصال را تست کن، `config()` را به‌روز کن، `DB::purge()`.
- خطای اتصال به فارسی و بدون جزئیات حساس.

## 3.4 مدیر بدون نقش [تست‌شده]
- مسیر: `InstallerController::createSuperAdmin`، `InstallCommand::createSuperAdmin`
- یک Action مشترک که نقش `super-admin` بدهد (بعد از 2.5).
- تست: بعد از نصب، کاربر `/admin` را 200 ببیند.

## 3.5 بسته‌ی انتشار برای cPanel
- مسیر: `deploy/scripts/build-release.sh`، `deploy/cpanel/index.php`
- zip شامل `vendor` و `public/build`، بدون `.env`، تست و فایل‌های توسعه.
- مسیرها با `/` ساخته شوند (zip فعلی ساخت ویندوز با `\` است).

## 3.6 بکاپ و بازیابی [از کد]
- مسیر: `app/Ops/Actions/BackupManager.php`، `RestoreManager.php`
- روی هاستی که `exec` بسته است، `mysqldump`/`tar` کار نمی‌کند: dump با PHP و `ZipArchive`.
- quote داخل `--exclude` را [بررسی] کن؛ بکاپ‌های قبلی نباید دوباره بسته شوند.
- تست: بکاپ → حذف داده → بازیابی.

## 3.7 کارهای زمان‌بندی
- مسیر: `routes/console.php`
- انتشار زمان‌بندی‌شده هر دقیقه باشد نه روزانه. راهنمای Cron در installer.

## پایان فاز
نصب کامل روی یک هاست واقعی cPanel با MySQL.
