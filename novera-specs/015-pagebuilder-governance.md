# SPEC-015: Page Builder — Governance, Security & Staging
Priority: M | Depends: 012, 014, 001 | Module: `PageBuilder`

## 1. هدف
کنترل دسترسی، امنیت خروجی، محیط تست و واردات/صادرات برای اینکه «کنترل کامل کاربر» به قیمت امنیت یا خرابی سایت نشود.

## 2. دسترسی
- FR-PBG-01 [M] Permission به‌ازای نوع سند، عملیات (ویرایش، Publish، حذف) و **ناحیه** (Header، Footer، صفحه خاص).
- FR-PBG-02 [M] Permission **به‌ازای Block/دسته Block** (مثلاً Content Manager فقط Blockهای محتوایی).
- FR-PBG-03 [M] **Locked Regions**: Section/Block قفل‌شده توسط مدیر ارشد؛ ویرایشگر محدود فقط محتوای مجاز را ویرایش می‌کند.
- FR-PBG-04 [M] **Client-safe Mode** برای آژانس‌ها: مشتری فقط فیلدهای تعیین‌شده (متن/تصویر/لینک) را ویرایش می‌کند، ساختار قفل است.
- FR-PBG-05 [M] جدا بودن Permission Publish از ویرایش؛ [V2] جریان تأیید (Review & Approve) قبل از Publish.

## 3. امنیت محتوا
- FR-PBG-10 [M] **هیچ PHP/JS دلخواهی** برای کاربر عادی اجرا نمی‌شود. HTML Block (محدود) با Allowlist تگ/ویژگی/پروتکل لینک (`http`, `https`, `mailto`, `tel`)، حذف Event Handler و `style` خطرناک، `rel=noopener` خودکار.
- FR-PBG-11 [M] **HTML/JS/CSS خام** فقط با Permission ویژه (`builder.raw_code`) برای Super Admin، با هشدار، Audit کامل و ثبت نسخه؛ قابل غیرفعال‌سازی کلی در تنظیمات.
- FR-PBG-12 [M] **Custom CSS** (Permission جدا): Scoped به Node/سند، Parser و Sanitizer (ممنوعیت `@import` خارجی، `expression`، `url()` غیرمجاز، `behavior`).
- FR-PBG-13 [M] اعتبارسنجی Schema سمت سرور در هر ذخیره/Publish؛ Settings ناشناخته حذف.
- FR-PBG-14 [M] **محدودسازی منابع خارجی**: Allowlist دامنه برای Embed/Iframe/Script؛ **CSP** مناسب برای صفحات سازنده؛ Embed با `sandbox`.
- FR-PBG-15 [M] جلوگیری از XSS ذخیره‌شده در همه Bindingها (Escape خروجی بر اساس Context: HTML/Attr/URL/CSS).
- FR-PBG-16 [M] SVG آپلودی Sanitize.
- FR-PBG-17 [M] محدودیت‌ها: عمق، تعداد Node، حجم، تعداد Query پویا، تعداد Embed (NFR-PBC-02).
- FR-PBG-18 [M] Blockهای افزونه‌ای با نشان «منبع»؛ Block از افزونه غیرفعال‌شده به‌صورت Placeholder امن رندر می‌شود، نه خطا.

## 4. Staging و محیط
- FR-PBG-20 [V2] **Staging/Draft Site**: Fork از طراحی کل (Templateها، Global Sections، Tokens) برای تست و سپس **Merge/Publish اتمیک**.
- FR-PBG-21 [M] بازگشت سریع (Rollback) به نسخه قبلی هر سند و هر Template.
- FR-PBG-22 [M] حالت تعمیر انتخابی برای یک صفحه.

## 5. واردات/صادرات
- FR-PBG-30 [M] **Export/Import** سند/Template/Component/Global Section به JSON امضادار نسخه‌دار.
- FR-PBG-31 [M] Import با **اعتبارسنجی کامل** (Schema، Block ناشناخته، منابع خارجی، کد خام)، گزارش مشکل، و نگاشت رسانه (دانلود/ایجاد مجدد در Queue).
- FR-PBG-32 [V2] Import/Export **کل سایت** (Tokens + همه اسناد + رسانه) و Starter Kit.
- FR-PBG-33 [V3] بازار الگو (از طریق Novera Cloud اختیاری).

## 6. ممیزی و مشاهده‌پذیری
- FR-PBG-40 [M] Audit برای Publish، Unpublish، Restore، Import، کد خام، تغییر Permission.
- FR-PBG-41 [M] لاگ خطاهای رندر با شناسه Node/سند؛ داشبورد «سلامت صفحه‌ساز» (Blockهای ناسازگار، Query سنگین، Embed بلاک‌شده).

## 7. معیار پذیرش
- ورودی `<img src=x onerror=...>` در Rich Text/HTML Block بدون Handler ذخیره/نمایش می‌شود (تست XSS).
- کاربر بدون `builder.raw_code` نمی‌تواند کد خام بگذارد؛ با API هم نمی‌تواند (تست Permission).
- ویرایشگر Client-safe نمی‌تواند Section قفل‌شده را حذف/جابه‌جا کند، حتی با فراخوانی مستقیم API.
- Import سندی با Block ناشناخته Publish را رد و گزارش دقیق می‌دهد.
- Embed از دامنه غیر Allowlist رندر نمی‌شود.
