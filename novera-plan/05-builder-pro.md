# گام ۵ — Builder Pro

مبنا: SPEC-013 و 015. مسیر پایه: `novera-builder-pro/`
ادیتور Pro را با لایسنس فعال **تست نکرده‌ام**؛ 5.2 را اول انجام بده.

### 5.1 فقط یک نسخه از کد **[از کد]**
- `novera-core/extensions/plugins/novera/builder-pro` نسخه‌ای متفاوت از `novera-builder-pro/` است و داخل هسته‌ی رایگان.
- کار: منبع فقط `novera-builder-pro/`؛ از هسته‌ی رایگان و zip انتشار حذف؛ اسکریپت ساخت zip افزونه (`scripts/build-plugin.sh` جدید).
- تمام وقتی: zip افزونه روی هسته‌ی تمیز نصب و فعال شود.
### 5.2 تست واقعی با لایسنس
- مسیر: `bootstrap/BuilderProServiceProvider.php`، `novera-cloud/`
- حالت‌ها: معتبر، منقضی (سایت سالم، ویرایش Pro قفل)، دامنه‌ی اشتباه، آفلاین. تصمیم D2 (ionCube).

## داده‌ی پویا
### 5.3 Data Source Registry و Binding (FR-PBD-01..05)
- مسیر: `src/Dynamic/BindingResolver.php`، `resources/editor/DynamicTagPicker.tsx`
- منبع‌ها در فاز ۱: post، term، site، user. ثبت منبع باید باز باشد تا فاز ۲ `product` را اضافه کند.
- تمام وقتی: فقط مسیر ثبت‌شده قبول شود و خروجی escape شود.
### 5.4 Query Loop (FR-PBD-10..15)
- نوشته‌ها و دسته‌ها: فیلتر، مرتب‌سازی، صفحه‌بندی، card template، حالت خالی، سقف ۴۸ آیتم. `pro.posts_grid` روی همین برود.
### 5.5 Display Conditions سمت سرور (FR-PBD-20..24) **[بررسی]**
- مسیر: `src/Conditions/`، `resources/editor/ConditionsBuilder.tsx`
- تمام وقتی: محتوای مخفی اصلاً در HTML نباشد و cache نشود.

## Theme Builder
### 5.6 وصل کردن سمت سرور **[از کد: وصل نیست]**
- مسیر: `src/ThemeBuilder/TemplateAssignmentResolver.php`، `resources/editor/ThemeBuilderPanel.tsx`
- کار: provider آن را به TemplateResolver هسته (3.10) وصل کند؛ الان پنل فقط meta ذخیره می‌کند.
- تمام وقتی: template «نوشته‌های دسته‌ی X» فقط روی همان دسته اعمال شود؛ تعارض هشدار بدهد (FR-PBD-31,34).
### 5.7 پیش‌نمایش با داده‌ی نمونه (FR-PBD-33)
### 5.8 Global Section و override در صفحه (FR-PBD-40)

## حاکمیت
### 5.9 Client-safe و قفل بخش‌ها (FR-PBG-03,04) **[از کد: `ClientSafeGuard` وصل نیست]**
- مسیر: `src/Governance/ClientSafeGuard.php`
- تمام وقتی: با فراخوانی مستقیم API هم قفل دور زده نشود.
### 5.10 Custom CSS محدود و sanitize (FR-PBG-12)

## بلاک‌ها
### 5.11 پانزده بلاک Pro، یکی‌یکی
- مسیر: `src/ProPluginHooks.php`، `bootstrap/BuilderProServiceProvider.php`، `resources/editor/main.tsx`
- برای هرکدام: schema واحد (الان دو جا تعریف شده: PHP و TSX) **[از کد]**، preview در canvas، کارکرد در سایت بدون inline script، ریسپانسیو، RTL، تست.
- `repeater` به‌جای textarea برای slides، items و fields.
- `pro.form` به ماژول فرم (2.4).
### 5.12 غیرفعال‌سازی امن (FR-PBG-18)
- تمام وقتی: با غیرفعال شدن Pro، صفحه‌ها خطا ندهند و داده‌ی بلاک‌ها پاک نشود.
