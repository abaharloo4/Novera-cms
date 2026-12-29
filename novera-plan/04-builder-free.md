# گام ۴ — بیلدر رایگان

مبنا: SPEC-012، 014، 015 و D-01.
مسیر پایه: `novera-core/`

## پایه (اول این‌ها)
### 4.1 Canvas با رندر واقعی (FR-PBE-04، D-17) **[از کد]**
- مسیر: `resources/builder/components/EditorApp.tsx`، `app/PageBuilder/Domain/CompilerService.php`
- علت: ادیتور renderer جدای خودش را دارد؛ خروجی سایت می‌تواند فرق کند.
- کار: canvas از API رندر سرور استفاده کند (debounce، فقط node تغییرکرده).
- تمام وقتی: canvas و صفحه‌ی منتشرشده یک HTML/CSS داشته باشند.
### 4.2 فونت canvas **[تست‌شده]**
- فونت وزیرمتن در iframe به خاطر CORS (origin برابر `null`) لود نمی‌شود.
### 4.3 CSP و استایل صفحه‌ی عمومی **[تست‌شده]**
- مسیر: `app/Ops/Http/SecurityHeadersMiddleware.php`، `CompilerService.php`
- علت: CSP ویژگی `style=""` را بلاک می‌کند.
- کار: همه‌ی استایل‌ها در CSS کامپایل‌شده با class؛ CSP را شل نکن.
- تمام وقتی: کنسول صفحه‌ی عمومی خطای CSP ندهد.
### 4.4 شکستن `EditorApp.tsx` (877 خط)
- کار: Canvas، Library، Layers، Inspector، Topbar. قبل از 4.5.

## ویرایش
### 4.5 Inspector خودکار از Settings Schema **[بررسی]**
- مسیر: `resources/builder/components/inspector/` (جدید)، `app/PageBuilder/Domain/BlockRegistry.php`
- کنترل‌ها: متن، عدد+واحد، رنگ/token، رسانه، لینک، select، toggle، repeater، richtext، فاصله‌ی چهارطرفه، border/shadow.
- تمام وقتی: افزودن بلاک جدید هیچ کد React اختصاصی نخواهد.
### 4.6 پنل استایل کامل **[تست‌شده: الان فقط رنگ متن و پس‌زمینه، padding عمودی، radius]**
- کار: تایپوگرافی، تراز، margin/padding چهارطرف، اندازه، border، shadow؛ حالت normal/hover/active/focus.
### 4.7 Layout واقعی (D-01) **[بررسی]**
- Section و Container: direction، columns، gap، wrap، align، order؛ با logical properties.
### 4.8 Responsive با ارث‌بری و مخفی‌سازی در دستگاه **[بررسی]**
### 4.9 Drag & Drop از کتابخانه، با قانون parent/child (FR-PBE-10) **[بررسی: تست نکردم؛ افزودن با کلیک کار می‌کند]**
### 4.10 ویرایش درجا، کپی/paste بلاک و استایل، Duplicate، میانبرها (FR-PBE-11,13,15)
### 4.11 Undo/Redo حداقل ۱۰۰ قدم و جست‌وجوی بلاک و Layers **[بررسی: undo هست]**

## ذخیره و انتشار
### 4.12 Autosave و بازیابی (FR-PBE-30) **[بررسی]**
### 4.13 Revision: لیست، پیش‌نمایش، بازگردانی (FR-PBE-31) **[از کد: route ندارد]**
- مسیر: `PageBuilderController.php`، `DocumentService.php`، `routes/web.php`
### 4.14 قفل ویرایش همزمان (FR-PBE-32) **[از کد: فقط چک نسخه هست]**
### 4.15 Unpublish، زمان‌بندی، لینک پیش‌نمایش خصوصی (FR-PBE-33,34) **[از کد: route ندارد]**
### 4.16 اعتبارسنجی هر بلاک هنگام ذخیره و خطای وابسته به node (FR-PBG-13، NFR عمق/تعداد/حجم) **[بررسی]**
- مسیر: `DocumentSchemaValidator.php`
### 4.17 بررسی‌کننده‌ی کیفیت: alt، ترتیب heading، کنتراست (FR-PBE-50)

## قالب‌ها و بلاک‌ها
### 4.18 هدر، فوتر، ۴۰۴، template نوشته و بایگانی **[از کد: روی سایت اعمال نمی‌شوند]**
- مسیر: `StorefrontController.php`، `TemplateResolver.php` (بعد از 3.10)
- تمام وقتی: معیار ۵ در فایل `00`.
### 4.19 بلاک‌های کم رایگان (طبق تصمیم D1)
- embed امن با allowlist و sandbox، ویدئوی آپارات **[از کد: نیست]**، فرم (2.4)، HTML امن با تست XSS.
- برای هر بلاک: `BlockRegistry.php`، renderer، preview، تست.
### 4.20 `srcset`، lazy، CSS فقط همان سند، fragment cache (FR-THM-40,41) **[بررسی]**

## دسترسی
### 4.21 permission جدا برای ویرایش، انتشار، کد خام (FR-PBG-01,05,11) و Audit (FR-PBG-40)
### 4.22 تست E2E ادیتور
- مسیر: `tests/e2e/` (جدید، Playwright)
- سناریو: ساخت صفحه → drag → استایل → موبایل → آپلود تصویر → انتشار → بررسی صفحه‌ی عمومی.
