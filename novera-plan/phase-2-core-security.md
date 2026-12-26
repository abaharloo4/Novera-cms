# فاز ۲ — امنیت بحرانی novera-core

## 2.1 تعریف مجوزها
- مسیر: `app/Core/Actions/RbacManager.php`، `database/seeders/RolesSeeder.php` (جدید)
- فهرست: `users.manage`, `plugins.manage`, `settings.write`, `entries.read/write/publish`, `media.read/write/delete`, `builder.edit/publish`, `webhooks.manage`
- نقش `content-manager` فقط محتوا، رسانه و بیلدر.

## 2.2 اعمال مجوز در پنل [تست‌شده]
- مسیر: `app/Core/Policies/`, `app/Content/Policies/` (خالی‌اند)، همه‌ی فایل‌های `app/Filament/Resources/**`
- مشکل: هر نقشی کاربران، افزونه‌ها و تنظیمات را باز می‌کند.
- برای هر Resource: `canViewAny/canCreate/canEdit/canDelete`. ترتیب: User، Plugin، Setting، بقیه.
- اکشن‌های سفارشی (آپلود و فعال‌سازی افزونه در `Plugins/Pages/ManagePlugins.php`) هم جدا چک شوند.
- کسی نتواند مدیر کل را ویرایش/حذف کند مگر مدیر کل؛ آخرین مدیر کل حذف نشود.
- تست: ماتریس نقش × صفحه.

## 2.3 routeهای بیلدر [تست‌شده]
- مسیر: `routes/web.php` (گروه `admin/builder`)، `app/PageBuilder/Http/PageBuilderController.php`
- مشکل: کاربر بدون نقش منتشر می‌کند.
- اصلاح: middleware مجوز؛ `builder.edit` برای پیش‌نویس و رسانه، `builder.publish` برای انتشار.

## 2.4 آپلود افزونه [از کد]
- مسیر: `app/Plugins/Actions/PluginManager.php` (`installFromZip`)
- آپلود افزونه یعنی اجرای کد: فقط مدیر کل + تأیید دوباره‌ی رمز (`app/Ops/Actions/SudoManager.php`).
- سقف حجم و تعداد فایل؛ استخراج در پوشه‌ی موقت و بعد جابه‌جایی.
- [بررسی] امضای بسته‌های رسمی.

## 2.5 ادمین پیش‌فرض [از کد]
- مسیر: `database/seeders/DatabaseSeeder.php`
- ساخت `admin@novera.ir` با رمز ثابت را حذف کن. محتوای نمونه را به `DemoSeeder` (جدید) ببر.

## 2.6 API [تست‌شده]
- مسیر: `app/Http/Controllers/Api/AuthController.php`، `app/Http/Middleware/ApiAbilityPermissionMiddleware.php`، `routes/api.php`
- توکن ability «*» دارد و middleware آن را رد می‌کند (403).
- اصلاح: توکن abilityهای واقعیِ مجوزهای کاربر را بگیرد و middleware مجوز RBAC را هم بررسی کند. فقط پذیرفتن «*» کافی نیست، چون دسترسی همه باز می‌شود.
- `RateLimiter::hit/clear` در login و `throttle:api` روی routeهای محافظت‌شده را بررسی کن.

## 2.7 XSS [از کد]
- مسیر: `app/Content/Actions/EntryManager.php`، `extensions/themes/novera-default/views/storefront/single.blade.php`
- `content_html` موقع ذخیره پاک‌سازی شود.
- `ContentSanitizer.php` و `MediaSecurityGuard::sanitizeSvg` با regex هستند؛ با کتابخانه جایگزین کن (`symfony/html-sanitizer`, `enshrined/svg-sanitize`).

## 2.8 وبهوک [بررسی]
- مسیر: `app/Api/Actions/WebhookManager.php`، `app/Api/Domain/SsrfGuard.php`
- مطمئن شو آدرس داخلی هنگام ثبت و ارسال رد می‌شود.

## پایان فاز
تست دسترسی برای همه‌ی نقش‌ها سبز؛ API با توکن کاربر مجاز 200 و غیرمجاز 403.
