# فاز ۰ — آماده‌سازی مخزن و محیط
هدف: پایه‌ی امن و تکرارپذیر قبل از دست‌زدن به کد.

## 0.1 Git
- مسیر: ریشه‌ی هر چهار پوشه (`novera-core`, `novera-cloud`, `novera-commerce`, `novera-builder-pro`)
- مخزن خصوصی بساز (core بعداً می‌تواند عمومی شود؛ بقیه خصوصی بمانند).
- پایان: اولین commit بدون `.env`، `database.sqlite`، `vendor`، `node_modules`.

## 0.2 حذف فایل‌های حساس از بسته [تست‌شده]
- مسیر: `novera-core/.env`، `novera-cloud/.env`، `*/database/database.sqlite`، `*/.gitignore`
- APP_KEY هر دو را دوباره بساز اگر zip را به کسی داده‌ای: `php artisan key:generate`
- پایان: zip جدید این فایل‌ها را ندارد.

## 0.3 تثبیت نسخه‌ی PHP [تست‌شده]
- مشکل: `composer.lock` به PHP 8.4 نیاز دارد ولی `composer.json` می‌گوید `^8.3`.
- مسیر: `novera-core/composer.json`، `novera-cloud/composer.json`
- تصمیم: حداقل PHP را انتخاب کن (پیشنهاد 8.3، چون روی هاست‌ها رایج‌تر است).
  `composer config platform.php 8.3.0 && composer update`
- `app/Ops/Actions/InstallerGuard.php` (الان 8.2) و `app/Ops/Actions/RequirementsChecker.php` را با همان عدد یکی کن.
- پایان: `composer install` روی همان نسخه بدون `--ignore-platform-reqs` موفق است.

## 0.4 CI
- مسیر: `*/.github/workflows/ci.yml` (موجود است؛ [بررسی] که واقعاً اجرا می‌شود)
- اجرای تست روی push، با SQLite و MySQL (`tests/run-multi-db.sh`، `phpunit.mysql.xml`).
- پایان: نشان سبز روی GitHub.
