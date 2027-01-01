# Plan
- موجود: `BuilderSettingsSchema::pluginSchema()` و `SettingsSchemaBuilder` (`toFilamentFields/save/load`). این schema الان هیچ مصرف‌کننده‌ای ندارد.
- جدید: `app/Filament/Pages/BuilderSettings.php`، `resources/views/filament/pages/builder-settings.blade.php`، `app/PageBuilder/Actions/BuilderSettings.php` (خواندن typed با cache).
- الگوی دسترسی و ظاهر: `LicenseActivationPage`.
- بخش‌های خارج از فرم (Tools، Role Manager، Element Manager، System Info) تب یا page جدا.
- Pro تب خودش را از طریق registry اضافه کند.
