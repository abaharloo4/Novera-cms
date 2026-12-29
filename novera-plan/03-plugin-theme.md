# گام ۳ — فلوی افزونه و تم

مبنا: SPEC-016 و 017. فاز ۲ کاملاً روی این گام بنا می‌شود.

## افزونه
### 3.1 چرخه‌ی کامل: حذف و آپدیت (FR-PLG-10..13) **[از کد: نیست]**
- مسیر: `novera-core/app/Plugins/Actions/PluginManager.php`، `ManagePlugins.php`
- کار: uninstall (پیش‌فرض داده بماند، گزینه‌ی «با داده»)، آپدیت از zip با بکاپ و rollback، رعایت وابستگی‌ها.
### 3.2 انتشار دوباره‌ی asset **[از کد]**
- مسیر: `PluginBootstrapper.php` (`publishAssets`)
- علت: فقط وقتی مقصد نیست کپی می‌شود؛ بعد از آپدیت فایل قدیمی می‌ماند.
- کار: کپی هنگام activate/update با شماره‌ی نسخه در URL.
### 3.3 Error Isolation (FR-PLG-14)  **[بررسی]**
- تمام وقتی: exception در boot یا hook افزونه سایت را نشکند، لاگ شود، و بعد از N خطا غیرفعال شود.
### 3.4 وصل کردن extension pointها **[از کد]**
الان فقط `blocks`، `admin_nav` و `editor_bundles` مصرف می‌شوند.
- مسیر: `app/Plugins/Registries/ExtensionRegistry.php`
- `routes` → `routes/web.php` و `api.php` (قبل از catch-all صفحات)
- `permissions` → جدول permission هنگام فعال‌سازی
- `templates`، `template_slots` → resolver تم و SlotHydrator
- `datasources` → Data Source Registry (5.3)
- `providers` → قرارداد کانال اعلان (2.8)
- تمام وقتی: هر کدام یک تست با افزونه‌ی نمونه داشته باشد.
### 3.5 صفحه و Resource ادمین از افزونه **[از کد: سازوکاری نیست]**
- مسیر: `app/Providers/Filament/AdminPanelProvider.php`
- تمام وقتی: افزونه یک Filament Resource اضافه کند که با غیرفعال شدن ناپدید شود. بدون این، ادمین فروشگاه در فاز ۲ ممکن نیست.
### 3.6 تنظیمات افزونه از Settings Schema (FR-PLG-24)
- بعد از 2.3.
### 3.7 Capability، امضا و هشدار (FR-PLG-12,21) **[بررسی]**
- تمام وقتی: ثبت بدون capability رد شود؛ zip امضا‌نشده هشدار بدهد.
### 3.8 route رزروشده برای افزونه‌ها **[از کد]**
- مسیر: `novera-core/routes/web.php`
- علت: `shop|cart|checkout` در regex هسته دستی نوشته شده. افزونه خودش مسیرش را رزرو کند.

## تم
### 3.9 چرخه‌ی تم: حذف، آپدیت (FR-THM-02، BR-THM-01) **[از کد]**
- مسیر: `app/Themes/Actions/ThemeManager.php`
### 3.10 وصل کردن TemplateResolver (FR-THM-10) **[از کد: هیچ‌جا استفاده نمی‌شود]**
- مسیر: `app/Themes/Domain/TemplateResolver.php`، `Http/StorefrontController.php`
- ترتیب: صفحه ← سفارشی‌سازی سایت ← child ← تم ← هسته/افزونه.
- تمام وقتی: view فروشگاه بدون تم `novera-store` هم fallback داشته باشد (الان `/shop` بدون آن 500 است **[تست‌شده]**).
### 3.11 Child theme (FR-THM-03) **[بررسی]**
### 3.12 Tokens و Customizer (FR-THM-20..25)
- مسیر: `app/Themes/Domain/TokenResolver.php`، `app/Filament/Resources/Themes/`
- کار: رنگ، تایپوگرافی، فاصله، radius، عرض کانتینر، فونت محلی WOFF2، حالت تاریک، پیش‌نمایش و Publish/Discard.
- تمام وقتی: تعویض تم رنگ برند کاربر را نگه دارد.
### 3.13 مرز تم (FR-THM-11)
- مسیر: `app/Themes/ViewModels/`، `tests/Feature/ThemesAndPlugins/`
- تمام وقتی: Architecture Test دسترسی Blade به Model را رد کند.

## ابزار توسعه‌دهنده
### 3.14 `make:plugin`، `make:theme`، `make:block` و افزونه‌ی نمونه (FR-PLG-40..43)
- مسیر: `app/Console/Commands/` (جدید)، `extensions/plugins/novera/example/` (جدید)، `docs/plugin-contract.md` (جدید)، `docs/theme-contract.md`
- تمام وقتی: معیار ۳ در فایل `00` با همین نمونه پاس شود.
