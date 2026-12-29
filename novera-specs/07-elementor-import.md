# وارد کردن JSON المنتور

## ورودی
- فایل `.json` تکی یا `.zip` قالب‌ها: `title, type, version "0.4", page_settings, content[]`.
- هر عنصر: `id, elType (container|section|column|widget), widgetType, isInner, settings, elements`.
- `settings` خالی ممکن است آرایه `[]` باشد، نه object.
- خروجی Website Kit کامل و خواندن مستقیم دیتابیس وردپرس: خارج از دامنه‌ی نسخه‌ی اول.

## مراحل
1. بررسی حجم، عمق، تعداد؛ رد JSON نامعتبر و zip slip.
2. Dry run و گزارش: تبدیل‌شده، ناقص، پشتیبانی‌نشده.
3. تأیید کاربر، ساخت سند **draft** (هیچ‌وقت منتشر مستقیم).
4. رسانه: دانلود اختیاری با SsrfGuard، allowlist نوع و سقف حجم.

## نگاشت
| Elementor | Novera |
|---|---|
| `elements` | `children` |
| `elType: section → column` | container ردیفی → container ستونی (`_column_size` → عرض درصدی) |
| `widgetType` | `elementorType` در تعریف ویجت (03 و 04) |
| `key_tablet`, `key_mobile` | `{desktop,tablet,mobile}` |
| `key_hover` | state |
| `margin/padding {top,right,bottom,left}` | Box منطقی؛ جهت right/left بر اساس dir مبدأ (کاربر انتخاب کند: LTR یا RTL) |
| `__globals__` (`globals/colors?id=primary`, `globals/typography?id=…`) | `$global`؛ اگر kit نبود مقدار پیش‌فرض و هشدار |
| `__dynamic__` | `$bind` برای tagهای شناخته‌شده، بقیه متن fallback |
| `custom_css` | بعد از sanitize، فقط با permission |

## ویجت ناشناخته (افزونه‌های جانبی)
node از نوع `unsupported` با JSON اصلی نگه داشته شود؛ در ادیتور هشدار، در سایت چیزی چاپ نشود. با اضافه‌شدن ویجت، دوباره تبدیل‌پذیر باشد.

## امنیت
فایل ورودی غیرقابل‌اعتماد است: HTML پاک‌سازی، shortcode اجرا نشود، `javascript:` حذف، attributes با allowlist.

## معیار پایان
۲۰ صفحه‌ی واقعی خروجی Elementor در `tests/fixtures/elementor/`؛ بدون خطای 500، هیچ عنصری بی‌صدا حذف نشود. ظاهر **صددرصد یکسان تضمین نمی‌شود**.

## اولین کار
یک صفحه با همه‌ی ویجت‌ها در Elementor Pro واقعی بساز و export کن؛ کلیدهای کنترل و `widgetType`ها از روی همان فایل نهایی شوند.
