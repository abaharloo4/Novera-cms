# فاز ۶ — افزونه‌ی Commerce و تم فروشگاه
وضعیت فعلی [تست‌شده]: ۵ تست پاس، اما فقط منطق در حافظه؛ بدون دیتابیس، Provider، route و پنل.
محدوده: حداقل لازم برای فروش. فیچر اضافه بعداً.

## 6.1 اتصال به هسته
- مسیر: `novera-commerce/plugin.json` (`autoload`, `providers`)، `src/CommerceServiceProvider.php` (جدید)، `composer.json`
- وابستگی مسیر `../novera-cloud/packages/license-guard` را به `packages/license-guard` داخل خود افزونه ببر.

## 6.2 دیتابیس و مدل‌ها
- مسیر: `database/migrations/`، `src/Catalog|Orders|Customers/Models/` (جدید)
- محصول، تنوع، دسته، سبد، سفارش، اقلام، پرداخت، حرکت انبار.

## 6.3 ذخیره‌سازی منطق موجود
- مسیر: `src/Inventory/InventoryLedger.php`، `src/Payments/WalletLedger.php`
- از آرایه به دیتابیس با transaction و قفل ردیف. تست: دو خرید هم‌زمانِ آخرین موجودی.
- کیف پول اگر برای نسخه‌ی اول لازم نیست، غیرفعال بماند.

## 6.4 قیمت و سفارش
- مسیر: `src/Pricing/PricingEngine.php`، `src/Orders/OrderStateMachine.php`
- اتصال به مدل‌ها؛ قیمت همیشه سمت سرور.
- [از کد] درصد تخفیف بالای ۱۰۰ و نرخ مالیات نامعتبر تست شوند.

## 6.5 پرداخت
- مسیر: `src/Payments/PaymentGatewayInterface.php`، `src/Payments/Gateways/` (جدید)
- زرین‌پال و کارت‌به‌کارت؛ همان قواعد verify فاز 1.3.

## 6.6 ارسال
- مسیر: `src/Shipping/` (جدید): روش ثابت و رایگان.

## 6.7 پنل
- مسیر: `src/Admin/` (جدید): محصول، سفارش، تنظیمات، با مجوزهای فاز ۲.

## 6.8 مسیرها و بلوک‌ها
- مسیر: `routes/web.php` افزونه، `src/Blocks/` (جدید): فهرست، محصول، سبد، تسویه، حساب.
- `routes/web.php` هسته از قبل `shop|cart|checkout|account` را کنار گذاشته؛ افزونه باید زودتر از fallback ثبت شود.

## 6.9 تم فروشگاه
- مسیر: `extensions/themes/novera-store/` (جدید)، طبق قرارداد 5.1؛ فقط ظاهر.

## پایان فاز
خرید کامل تا پرداخت آزمایشی؛ غیرفعال‌کردن تم، داده را از بین نبرد.
