# SPEC-011: Content, Forms & Media
Priority: M | Depends: 001, 018 | Modules: `Content`, `Media`, `Forms`

## 1. هدف
مدیریت محتوای ساختاریافته (مقاله، صفحه سیستمی)، رسانه و فرم‌ها. چیدمان بصری همه صفحات با Page Builder (SPEC-012+) انجام می‌شود؛ این ماژول داده و گردش کار را نگه می‌دارد.

## 2. نیازمندی‌ها
**صفحه و مقاله**
- FR-CNT-01 [M] انواع صفحه (`pages.type`): static، landing، system (درباره ما، تماس، قوانین)، template-bound.
- FR-CNT-02 [M] مقاله، دسته مقاله، نویسنده، برچسب، تصویر شاخص، خلاصه، زمان مطالعه.
- FR-CNT-03 [M] وضعیت: draft، scheduled، published، archived؛ **انتشار زمان‌بندی‌شده** با Scheduler.
- FR-CNT-04 [M] نسخه‌بندی محتوا (Revision) با بازگردانی.
- FR-CNT-05 [M] ویرایشگر متن غنی فارسی/RTL (جدول، لینک، تصویر، ویدئو، کد، Sanitize سمت سرور).
- FR-CNT-06 [M] دیدگاه با تأیید/اسپم‌فیلتر/پاسخ تو در تو.
- FR-CNT-07 [M] منوها (درختی، چندمکانی) و Mega Menu (Block در Page Builder).
- FR-CNT-08 [M] Redirect از ماژول SEO مصرف می‌شود (D-09).

**رسانه**
- FR-MED-01 [M] کتابخانه رسانه: پوشه، جست‌وجو، برچسب، Alt/Title، اطلاعات فایل.
- FR-MED-02 [M] اعتبارسنجی MIME/حجم/ابعاد، نام‌گذاری امن، ضد Polyglot و SVG Sanitize.
- FR-MED-03 [M] Thumbnail و نسخه‌های ریسپانسیو؛ **تبدیل خودکار WebP/AVIF** [V2 AVIF].
- FR-MED-04 [M] Driverهای Local/Public/S3-Compatible؛ فایل خصوصی با لینک امضاشده؛ [V2] CDN.
- FR-MED-05 [V2] ویرایش ساده تصویر (برش، چرخش)، حذف امن فایل‌های بدون استفاده (Usage Tracking).

**فرم‌ها**
- FR-FRM-01 [M] **Form Builder**: فیلدها (متن، چندخطی، انتخاب، چک‌باکس، آپلود، تاریخ شمسی، موبایل، ایمیل)، اعتبارسنجی، شرط نمایش، Honeypot و Captcha قابل جایگزینی.
- FR-FRM-02 [M] ثبت پاسخ‌ها، خروجی CSV، اعلان به مدیر (SMS/Email/پنل)، پاسخ خودکار به کاربر.
- FR-FRM-03 [V2] اتصال فرم به تیکت (SPEC-024) و درخواست قیمت/Quote.
- FR-FRM-04 [M] درج فرم در Page Builder به‌صورت Block.

**صفحات سیستمی**
- FR-CNT-20 [M] حالت «به‌زودی» و تعمیر با صفحه قابل طراحی.
- FR-CNT-21 [M] صفحه ۴۰۴/۵۰۰ قابل طراحی.
- FR-CNT-22 [V2] نوار اعلان سراسری (زمان‌دار، قابل بستن، هدف‌دار).

## 3. قوانین
- BR-CNT-01 محتوای منتشرشده با Draft جدید تغییر نمی‌کند تا Publish بعدی.
- BR-CNT-02 هر HTML ورودی کاربر Sanitize شده (Allowlist) ذخیره/نمایش می‌شود.
- BR-CNT-03 حذف رسانه در حال استفاده با هشدار و فهرست مصرف‌کننده‌ها.
- BR-CNT-04 Slug صفحات سیستمی (مثل /cart) رزرو و قابل تصاحب نیست.

## 4. داده
`pages`، `page_revisions`(مشترک با SPEC-012)، `posts`، `post_categories`، `post_tags`، `comments`، `menus`، `menu_items`، `media_files`، `media_folders`، `media_usages`، `forms`، `form_fields`، `form_submissions`، `announcements`.

## 5. Event
`content.published`، `comment.created`، `form.submitted`، `media.uploaded`.

## 6. معیار پذیرش
- مقاله زمان‌بندی‌شده دقیقاً در زمان تعیین‌شده منتشر می‌شود.
- آپلود فایل PHP با پسوند تغییر‌یافته رد می‌شود.
- پاسخ فرم با فیلد تاریخ شمسی در دیتابیس به میلادی/UTC ذخیره می‌شود.
