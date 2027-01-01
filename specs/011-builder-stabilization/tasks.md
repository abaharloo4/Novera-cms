# Tasks: SPEC-011
مسیرها نسبت به `novera-core/` مگر ذکر شود.

- [x] T01 (FR-STB-09): در ریشه‌ی مخزن `git checkout fc95eff -- novera-specs`. فایل‌های `00-overview`…`07-elementor-import` جدید را به `specs/010-builder-elementor-parity/parity/` منتقل کن.
- [x] T02 (01): تست `tests/Feature/ThemesAndPlugins/PluginWebBootTest.php`: با دیتابیس فایلی/MySQL که جدول `plugins` و یک افزونه‌ی active دارد، برنامه‌ی تازه boot شود و providerش load شده باشد. `Model::unsetConnectionResolver()` قبل از boot تا حالت وب شبیه‌سازی شود.
- [x] T03 (01): اصلاح `app/Plugins/PluginsServiceProvider.php`. manifest نمونه باید `providers` و capabilityهای `core.providers.register`, `core.routes.register` داشته باشد؛ route از طریق `ExtensionRegistry` ثبت شود.
- [x] T04 (08): دو تست fail روی MariaDB به خاطر `permissions.slug`؛ ستون درست `name` است. تست را اصلاح کن.
- [x] T05 (02): تست HTTP برای `POST /admin/builder/import/elementor` (انتظار 201). در `ElementorImportController.php` فراخوانی را به `create(title:, docType:, locale:, initialPayload:, authorId:)` تغییر بده.
- [ ] T06 (02): دکمه‌ی «وارد کردن از Elementor» در `resources/builder/` (انتخاب فایل، جهت RTL/LTR، پیش‌نمایش گزارش، تأیید، رفتن به سند).
- [ ] T07 (03): تست و component تب در `resources/js/` برای `[data-nv-tabs]`: `aria-selected`، `hidden`، کلیدهای چپ/راست با رعایت RTL. چند ویجت تب در یک صفحه مستقل باشند.
- [ ] T08 (04): تست HTTP: صفحه‌ی منتشرشده با بلاک form باید `<form` با CSRF و فیلدهای تعریف‌شده داشته باشد. renderer را در `app/PageBuilder/Domain/` بساز و روی `builder.render.slot` ثبت کن. پیام موفق/خطا و honeypot. فرم ناموجود: چیزی چاپ نشود.
- [ ] T09 (05): تست نصب از بدون `.env`/sqlite. رفع در `app/Ops/Http/Controllers/InstallerController.php`، `app/Ops/Actions/EnvWriter.php`، `public/index.php`. بعد از نصب صفحه‌ی خانه‌ی اولیه ساخته شود.
- [ ] T10 (06): تست رفت‌وبرگشت؛ رفع `app/Ops/Actions/RestoreManager.php` (خط‌های 68 و 103) مطابق `BackupManager`.
- [ ] T11 (07): در `novera-builder-pro/bootstrap/BuilderProServiceProvider.php` ثبت widget و renderer را قبل از `isProLicensed()` ببر؛ وضعیت قفل را روی تعریف ویجت بگذار. ذخیره‌ی node تازه یا تغییر node‌ Pro بدون لایسنس رد شود؛ node دست‌نخورده حفظ شود.
- [ ] T12 (07): Client-safe: `property_exists($document,'active_revision_id')` روی مدل همیشه false است؛ پرچم از نسخه‌ی قبلی سند خوانده شود، نه payload. تست: حذف ساختار رد شود.
- [ ] T13 (08): صفر کردن خطاهای Pint و PHPStan در core و builder-pro. job کامرس در CI فعلاً `continue-on-error`.
- [ ] T14: اجرای checklist و گزارش با خروجی واقعی.
