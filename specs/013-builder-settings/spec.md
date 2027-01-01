# SPEC-013 — صفحه‌ی تنظیمات بیلدر در ادمین (مثل Elementor)

صفحه‌ی Filament «صفحه‌ساز» در منوی ادمین. چیدمان و نام بخش‌ها الهام‌گرفته؛ کد و متن Elementor کپی نمی‌شود.

| صفحه/تب | گزینه‌ها | اثر لازم |
|---|---|---|
| General | انواع محتوای دارای بیلدر؛ خاموش کردن رنگ/فونت پیش‌فرض | دکمه‌ی «ویرایش با بیلدر»؛ خروجی CSS |
| Integrations | captcha، نشان، Google Maps (secret رمزشده) | فرم و نقشه |
| Advanced | `css_print_method`, `font_display` | کامپایل و layout |
| Performance | element cache و TTL، lazy پس‌زمینه، اولویت LCP | رندر |
| Features | feature flag | ویجت آزمایشی |
| Tools | بازسازی CSS، Safe Mode، جایگزینی URL با پیش‌نمایش و بکاپ، maintenance/coming soon، برگشت نسخه | واقعی |
| Role Manager | هر نقش: بدون دسترسی / فقط محتوا / طراحی / انتشار / کد / SVG / قالب | سمت سرور |
| Element Manager | خاموش کردن ویجت و محل استفاده | در پنل بیلدر پنهان؛ محتوای منتشرشده بماند |
| System Info | PHP، DB، مجوزها، افزونه‌ها، دانلود گزارش | بدون secret |

FR-SET-01: هر گزینه باید رفتار واقعی را تغییر دهد؛ گزینه‌ی بی‌اثر نمایش داده نشود.
FR-SET-02: permission `builder.settings.manage`؛ Tools خطرناک با Sudo و Audit.
Custom Code و Custom Fonts در این فاز نیست.
