# فاز ۴ — پایدارسازی بیلدر رایگان
من ویرایشگر را در مرورگر اجرا نکرده‌ام؛ 4.1 اول انجام شود و باگ‌هایش به همین فایل اضافه شود.

## 4.1 تست دستی ویرایشگر [بررسی]
- مسیر: `resources/builder/**`، `resources/views/builder/editor.blade.php`
- چک‌لیست: ساخت صفحه، افزودن/جابه‌جایی/حذف هر بلوک، ریسپانسیو، آپلود تصویر، ذخیره، انتشار، RTL.

## 4.2 استایل‌ها و CSP [از کد]
- مسیر: `app/Ops/Http/SecurityHeadersMiddleware.php`، `extensions/themes/novera-default/views/layouts/app.blade.php`
- CSP صفحه‌ی عمومی ویژگی `style=""` را مسدود می‌کند؛ در مرورگر بررسی کن. استایل داخل متن را به کلاس CSS ببر.

## 4.3 اعتبارسنجی سند [از کد]
- مسیر: `app/PageBuilder/Domain/DocumentSchemaValidator.php`، `CompilerService.php`
- خطای اعتبارسنجی باید 422 با پیام فارسی بدهد نه 500.
- مقادیر `style` و `$token` برای ورودی غیرمنتظره تست شوند.

## 4.4 ذخیره و نسخه‌ها [از کد]
- مسیر: `app/PageBuilder/Actions/DocumentService.php`
- شماره‌ی نسخه داخل transaction با قفل؛ پاک‌سازی autosaveهای قدیمی.
- هشدار وقتی دو نفر هم‌زمان ویرایش می‌کنند.

## 4.5 پیش‌نمایش [از کد]
- مسیر: `PageBuilderController::edit`
- `previewUrl` نسخه‌ی منتشرشده را نشان می‌دهد، نه پیش‌نویس. route پیش‌نمایش پیش‌نویس با مجوز بساز.

## 4.6 تست
- مسیر: `resources/builder/__tests__/builder.test.ts`، `tests/Feature/PageBuilder/`
- یک تست سرتاسری با Playwright: ساخت → انتشار → دیدن صفحه.

## پایان فاز
یک صفحه‌ی کامل فارسی بدون کدنویسی ساخته و درست نمایش داده شود.
