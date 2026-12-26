# فاز ۷ — Builder Pro و لایسنس

## 7.1 داده‌ی بلوک‌ها [از کد]
- مسیر: `bootstrap/BuilderProServiceProvider.php`، `resources/editor/**`
- `settingsSchema` هر ۱۵ بلوک خالی است؛ فیلدهای هر بلوک تعریف و در ویرایشگر بررسی شوند.
- `pro.posts_grid` کلید `recent_posts` را می‌خواهد که هسته نمی‌فرستد؛ همیشه خالی است.

## 7.2 بلوک‌های ناقص [از کد]
- مسیر: `src/ProPluginHooks.php`
- فرم: بدون action و CSRF، ارسال نمی‌شود. شمارش معکوس: بدون JS. فهرست مطالب: خالی. اسلایدر، تب و تیتر متحرک: فقط ظاهر ساده.
- برای نسخه‌ی اول هر بلوک ناقص را یا کامل کن یا حذف.
- استایل‌ها با CSP (4.2) سازگار شوند.

## 7.3 لایسنس
- مسیر: `src/License/*`، `config/public_keys.php`، `packages/license-guard/`، `app/Plugins/Actions/LicenseClient.php` در core
- کلید عمومی واقعی؛ کلید خصوصی فقط در cloud.
- فرم فعال‌سازی در پنل و تمدید خودکار (`LicenseRefreshCommand`).
- انقضا: صفحه‌های منتشرشده سالم بمانند. الان بلوک‌ها ثبت نمی‌شوند [از کد]؛ رندر باید جدا از ویرایش باشد.

## 7.4 ionCube
- `requires_ioncube: true` است. [بررسی] پشتیبانی ionCube برای نسخه‌ی PHP انتخابی و روی هاست‌های هدف، پیش از تصمیم نهایی.

## 7.5 انتشار بسته
- مسیر: `novera-cloud/deploy/ci/commercial-plugin-release.yml`، `app/Cloud/Http/CloudReleaseController.php`
- بسته امضا شود و core امضا و sha256 را قبل از نصب بررسی کند.

## پایان فاز
خرید → فعال‌سازی → استفاده → انقضا روی سایت آزمایشی.
