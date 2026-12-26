# فاز ۱ — امنیت بحرانی novera-cloud
تا پایان این فاز cloud را آنلاین نکن.

## 1.1 ورود بدون رمز [تست‌شده]
- مسیر: `app/Cloud/Http/CheckoutController.php` (متد `store`)
- مشکل: اگر ایمیل موجود باشد، `Auth::login` بدون بررسی رمز اجرا می‌شود.
- اصلاح: کاربر موجود و مهمان → خطا و هدایت به `portal.login`. `Auth::login` فقط برای حسابی که همین حالا ساخته شده.
- تست: خرید با ایمیل موجود و رمز غلط → کاربر لاگین نشده باشد.

## 1.2 دسترسی پنل با دامنه‌ی ایمیل [تست‌شده]
- مسیر: `app/Models/User.php` (`canAccessPanel`)، migration جدید `add_is_admin_to_users`
- مشکل: هر کسی با ایمیل ساختگی `x@novera.ir` ثبت‌نام کند وارد ادمین می‌شود.
- اصلاح: ستون `is_admin` (خارج از fillable)، ساخت ادمین با دستور `php artisan cloud:make-admin` (جدید).
- تست: ثبت‌نام با `@novera.ir` → `/admin` برابر 403.

## 1.3 تأیید پرداخت [تست‌شده]
- مسیرها: `CheckoutController.php` (`store`, `callback`)، `app/Cloud/Gateways/PaymentGateway.php` و `ZarinpalGateway.php` (جدید)، `config/services.php`، `app/Cloud/Models/CloudOrder.php`
- کارها:
  1. `store`: درخواست پرداخت به درگاه، ذخیره‌ی Authority روی سفارش، redirect به درگاه.
  2. `callback`: Authority باید با سفارش یکی باشد؛ verify سمت سرور با مبلغ سفارش؛ `Status` آدرس ملاک نیست.
  3. قفل ردیف سفارش (`lockForUpdate`) تا دو لایسنس صادر نشود.
  4. sandbox فقط در `local/testing`.
  5. واحد مبلغ (تومان/ریال) را با مستندات درگاه تطبیق بده.
- تست: callback جعلی → لایسنس صادر نشود؛ callback تکراری → فقط یک لایسنس.

## 1.4 دسترسی به رسید و کلید [از کد]
- مسیر: `callback` و `resources/views/checkout/receipt.blade.php`
- رسید هر سفارش با دانستن شماره‌ی آن باز می‌شود. فقط صاحب سفارش ببیند.

## 1.5 رمز پیش‌فرض ادمین [از کد]
- مسیر: `database/seeders/DatabaseSeeder.php`
- رمز ثابت را حذف کن؛ از 1.2 استفاده شود.

## 1.6 API لایسنس [از کد]
- مسیر: `routes/api.php`، `app/Cloud/Http/CloudLicenseController.php`، `app/Cloud/Actions/LicenseIssuer.php`
- `register-free` برای هر دامنه‌ای بدون اثبات مالکیت لایسنس می‌سازد: محدودیت نرخ سخت‌تر.
- `deactivate` فقط با کلید معتبر و لاگ ثبت شود.
- دامنه‌های `dev.`/`staging.` سهمیه مصرف نمی‌کنند و دامنه‌ی متفاوت می‌پذیرند (`packages/license-guard/src/LicenseGuard.php`): سقف تعداد بگذار.

## پایان فاز
هر دو سناریوی نفوذ (1.1 و 1.2) و خرید جعلی در تست شکست بخورند.
