# فاز ۵ — سیستم تم و افزونه
فیچر جدید نیست؛ پیش‌نیاز Commerce و تم فروشگاه است.

## 5.1 قرارداد تم
- مسیر: `extensions/themes/<slug>/theme.json`، `docs/theme-contract.md` (جدید)
- ساختار پوشه، viewهای اجباری، tokens، assets، نسخه‌ی سازگار هسته.
- قانون: تم داده و منطق ندارد.

## 5.2 مدیریت تم [از کد]
- مشکل: `novera-default` ثابت در کد است؛ جدول `themes` استفاده نمی‌شود.
- مسیر: `app/Themes/Actions/ThemeManager.php` (جدید)، `app/Themes/Models/Theme.php` (جدید)، `ThemesServiceProvider.php`، `StorefrontController.php`
- نصب، فعال‌سازی، fallback به تم پیش‌فرض؛ namespace ثابت `theme::`.

## 5.3 صفحه‌ی تم در پنل
- مسیر: `app/Filament/Resources/Themes/` (جدید)
- آپلود zip با همان محافظت‌های 2.4.

## 5.4 چرخه‌ی افزونه
- مسیر: `app/Plugins/PluginBootstrapper.php`، `Actions/PluginManager.php`، `Domain/PluginManifest.php`
- اجرای migration افزونه هنگام فعال‌سازی و آپدیت؛ حذف امن (داده بماند مگر کاربر بخواهد).
- [از کد] وابستگی‌ها هنگام غیرفعال‌سازی هم بررسی شوند؛ `core_compat` چک شود.
- [بررسی] `boot` افزونه دوبار اجرا نشود.

## 5.5 نقاط اتصال
- مسیر: `app/Core/Domain/HookBus.php`، `app/Plugins/Registries/ExtensionRegistry.php`
- افزونه بتواند route، منوی پنل، بلوک، مجوز و اسلات قالب اضافه کند.
- یک افزونه‌ی نمونه در `tests/fixtures/` که همه را آزمایش کند.

## پایان فاز
تم دوم نصب و تعویض شود و محتوا سالم بماند.
