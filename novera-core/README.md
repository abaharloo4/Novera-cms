# Novera CMS Core

هسته مدیریت محتوای ماژولار، فارسی/RTL و آماده اجرا روی هاست اشتراکی (MySQL بدون نیاز به `npm` یا ترمینال روی سرور).

## نیازمندی‌ها
- PHP 8.3+ با اکستنشن‌های `pdo`, `mbstring`, `openssl`, `json`, `ctype`, `fileinfo` (پیشنهادی: `sodium`, `intl`, `gd`)
- MySQL 8+، PostgreSQL 14+ یا SQLite

## نصب روی هاست اشتراکی (از بسته انتشار)
1. بسته انتشار ساخته شده با `deploy/scripts/build-release.sh <version>` را آپلود و استخراج کنید (شامل `vendor/` و `public/build/` است).
2. آدرس سایت `/installer` را در مرورگر باز کنید. فایل `.env` و `APP_KEY` پیش از بوت ساخته می‌شوند.
3. اطلاعات دیتابیس و حساب مدیر کل را وارد کنید. پس از نصب، صفحه خانه اولیه ساخته می‌شود و `/` و `/admin` آماده استفاده هستند.

## توسعه محلی
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm ci && npm run build
```

برای بارگذاری داده‌ی دمو:
```bash
php artisan db:seed --class=DemoSeeder
```

## زمان‌بند و صف بدون worker
تنها یک Cron Job کافی است:
```cron
* * * * * php /path/to/novera-core/artisan schedule:run >> /dev/null 2>&1
```
صف دیتابیس به‌صورت خودکار با `queue:work --stop-when-empty` خالی می‌شود و heartbeat زمان‌بند در کش ذخیره می‌گردد.

## ابزارهای توسعه‌دهنده
- ساخت افزونه: `php artisan make:plugin vendor/name`
- ساخت تم یا child theme: `php artisan make:theme my-theme --parent=novera-default`
- ساخت بلاک بیلدر: `php artisan make:block promo_banner --plugin=vendor/name`
- قرارداد افزونه: [docs/plugin-contract.md](../docs/plugin-contract.md)

## بکاپ، بازیابی و آپدیت
- `BackupManager::create()` از مسیر pure-PHP به‌عنوان جایگزین `exec`/`mysqldump`/`tar` پشتیبانی می‌کند و manifest افزونه‌ها/تم‌ها و فایل‌های آن‌ها (`extensions.zip`) را بدون بازگشت‌پذیری روی `backups/` ذخیره می‌کند.
- `UpdateManager::applyPackage()` قبل از تغییر، هش `SHA-256`، فضای دیسک و امنیت مسیرهای zip را بررسی می‌کند، بکاپ می‌گیرد، در حالت maintenance مهاجرت را اجرا می‌کند و در صورت شکست سلامت سیستم به‌طور خودکار rollback انجام می‌دهد.

## تست و کیفیت
```bash
php -d memory_limit=1G vendor/bin/pest
vendor/bin/pint --test
php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress
npm run build
npx vitest run
```

## اندپوینت سلامت
`/health` وضعیت دیتابیس و سرویس‌ها را برمی‌گرداند. اگر `novera.health_token` تنظیم شود، ارسال هدر `X-Health-Token` یا پارامتر `?token=` الزامی است.
