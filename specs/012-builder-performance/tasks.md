# Tasks: SPEC-012 (مسیرها نسبت به `novera-core/`)
- [x] T01: fixture صفحه‌ی مرجع و تست `tests/Feature/PageBuilder/PerformanceBudgetTest.php` (حجم gzip، تعداد عنصر، URL خارجی، تعداد query). عدد فعلی را ثبت کن.
- [x] T02: `styles`/`script` در `app/PageBuilder/Domain/WidgetDefinition.php`؛ مهاجرت قاعده‌های `baseBlockRules()` به تعریف ویجت‌ها.
- [ ] T03: CSS به فایل hashدار؛ پاک‌سازی فایل قدیمی هنگام انتشار؛ fallback داخلی اگر storage link نبود.
- [ ] T04: بارگذاری JS به تفکیک ویجت در `vite.config.js` و layout تم‌ها.
- [ ] T05: کوچک‌کردن DOM رندرها (`CompilerService`, `ExtendedCoreBlocks`, `FreeExtraWidgets`)؛ snapshot test.
- [ ] T06: تصویرها و lazy؛ embed/ویدئو/نقشه با کلیک.
- [ ] T07: فونت: حذف CSS فونت استفاده‌نشده از `extensions/themes/*/views/layouts/app.blade.php`؛ preload فونت فارسی فعال.
- [ ] T08: ظاهر یکسان canvas و سایت: استایل پایه‌ی ویجت‌ها (تیتر و دکمه روی سایت بی‌استایل‌اند) در یک CSS مشترک؛ reset تم روی `.nb-*` اثر نگذارد.
- [ ] T09: تست Playwright با اندازه‌گیری LCP/CLS و بررسی کنسول.
