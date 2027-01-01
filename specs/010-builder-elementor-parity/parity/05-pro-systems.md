# سیستم‌های Pro

## 1. Theme Builder
- انواع: header, footer, single (page/post/CPT), archive, search, 404, loop-item، و در فاز ۲ product/product-archive.
- Conditions: include/exclude؛ entire site، نوع محتوا، مورد خاص، taxonomy/term، author، date، front page.
- اولویت: خاص‌تر برنده؛ exclude مقدم؛ تعارض هشدار بدهد.
- پیش‌نمایش با داده‌ی نمونه‌ی انتخابی.
- موجود: `TemplateAssignmentResolver` (ثبت می‌شود؛ **[بررسی]** هسته آن را صدا می‌زند).

## 2. Popup Builder
- تنظیم: width, height, position, overlay, close button, animation ورود/خروج، جلوگیری از بستن.
- Triggers: page load, scroll %, scroll to element, click N, inactivity, exit intent.
- Rules: بعد از N بازدید/نشست، تا X بار، منبع ورود، دستگاه، لاگین، بازه‌ی زمانی.
- اکشن لینک: open/close/toggle popup.
- a11y: focus trap، Escape، برگشت focus. موجود: `PopupService` **[بررسی]**.

## 3. داده‌ی پویا
- منبع‌ها: post, term, author, user, site, request (allowlist), archive، custom fields (FieldGroups موجود)؛ product در فاز ۲.
- هر کنترل `dynamic` آیکون انتخاب دارد؛ گزینه‌ها: before, after, fallback, date format (شمسی).
- فقط مسیر ثبت‌شده؛ خروجی escape؛ URL فقط با scheme مجاز.

## 4. Loop و Query
- Loop item یک سند مستقل است.
- Query: source, include/exclude (term, author, id), date, order, offset, sticky, current query, query ID برای hook افزونه.
- سقف 100 آیتم در صفحه؛ offset و pagination با هم درست کار کنند؛ N+1 ممنوع.
- template جایگزین در موقعیت N، عرض چندستونه.

## 5. فرم
- فیلدها: text, email, textarea, url, tel (موبایل ایران), radio, select, checkbox, acceptance, number, date (شمسی), time, file (نوع و حجم محدود), password, html, hidden, step، کد ملی.
- هر فیلد: label, placeholder, required, width responsive, default (dynamic), ID, شرط نمایش.
- Actions: ذخیره (Submissions)، email، email دوم، redirect، webhook (با SsrfGuard)، popup، پیامک (provider افزونه).
- ضداسپم: honeypot, throttle, captcha قابل تعویض. پیام‌ها قابل ویرایش.
- action و فیلدها فقط سمت سرور خوانده شوند، نه از درخواست کاربر.

## 6. Motion و Sticky
- Entrance animation + delay و duration.
- Scrolling: vertical, horizontal, transparency, blur, rotate, scale؛ نسبت به viewport یا page.
- Mouse: track, 3D tilt.
- Sticky: top/bottom، دستگاه‌ها، offset، effects offset، ماندن داخل parent.
- فقط transform/opacity؛ احترام به `prefers-reduced-motion`.

## 7. سایر
| قابلیت | الزام |
|---|---|
| Global Widget / Components | یک منبع، چند نمونه، override محدود، unlink |
| Global Classes و Variables | استایل نام‌دار قابل‌استفاده‌ی مجدد؛ متغیر رنگ، فونت، اندازه |
| Custom CSS | عنصر، صفحه، سایت؛ scoped و sanitize |
| Custom Code | head / body start / body end با شرط و اولویت؛ فقط permission مدیر کل + تأیید رمز؛ با CSP nonce |
| Custom Fonts / Icons | آپلود WOFF2 / مجموعه‌ی SVG پاک‌سازی‌شده |
| Display Conditions | سرور؛ AND/OR؛ login, role, date/time, URL param (allowlist), دستگاه (فقط CSS)، داده‌ی پویا |
| Notes | یادداشت، پاسخ، resolve |
