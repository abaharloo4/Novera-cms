# تنظیمات

سه سطح: **افزونه** (پنل Filament)، **سایت** (داخل ادیتور)، **صفحه**. همه با schema نوع‌دار؛ secretها رمزشده. ستون‌ها از دانش من از Elementor است؛ با نصب واقعی تطبیق شود.

## 1. تنظیمات افزونه — `پنل ← صفحه‌ساز`
| تب | گزینه‌ها |
|---|---|
| General | انواع محتوای فعال برای بیلدر، غیرفعال‌کردن رنگ/فونت پیش‌فرض |
| Integrations (Pro) | کلید captcha، نقشه (نشان/Google)، Adobe Fonts، سرویس‌های ایمیل‌مارکتینگ و پیامک از طریق افزونه، Stripe/PayPal |
| Advanced | روش چاپ CSS (فایل/داخلی)، حالت بارگذاری جایگزین ادیتور، آپلود فایل بدون فیلتر (**پیشنهاد: ساخته نشود؛ فقط SVG پاک‌سازی‌شده**)، font-display |
| Performance | element cache و TTL، lazy تصویر پس‌زمینه، اولویت LCP، بارگذاری asset به تفکیک ویجت |
| Features | فعال/غیرفعال‌کردن قابلیت‌های آزمایشی |

| صفحه | گزینه‌ها |
|---|---|
| Tools | بازسازی CSS، همگام‌سازی کتابخانه، Safe Mode، جایگزینی URL (با پیش‌نمایش و بکاپ)، برگشت نسخه (از UpdateManager)، حالت maintenance / coming soon با انتخاب قالب و نقش‌های مجاز |
| Role Manager | به تفکیک نقش: دسترسی به ادیتور، فقط محتوا، طراحی، انتشار، custom code، آپلود SVG، قالب‌ها |
| Element Manager | خاموش‌کردن ویجت‌ها و نمایش محل استفاده |
| Templates | فهرست، نوع، import/export |
| Submissions | جست‌وجو، وضعیت خوانده‌شده، خروجی CSV، لاگ اکشن‌ها |
| Custom Fonts / Icons / Code | 05 بند 7 |
| System Info | PHP، دیتابیس، افزونه‌ها، مجوز نوشتن، دانلود گزارش بدون secret |
| License | موجود (`LicenseActivationPage`) |

## 2. تنظیمات سایت (Design System)
| بخش | گزینه‌ها | الان [از کد] |
|---|---|---|
| Global Colors | Primary, Secondary, Text, Accent + سفارشی | ۸ رنگ ثابت؛ افزودن سفارشی اضافه شود |
| Global Fonts | Primary, Secondary, Text, Accent + سفارشی، responsive | فقط انتخاب فونت |
| Typography | body، لینک، H1 تا H6 | بخشی |
| Buttons | typography، رنگ، border، radius، padding، hover | radius |
| Images | border, radius, opacity, shadow, filters | نیست |
| Form Fields | label, field, focus | نیست |
| Site Identity | نام، توضیح، لوگو، favicon | **[بررسی]** |
| Background | دسکتاپ، موبایل، رنگ نوار مرورگر | رنگ |
| Layout | عرض محتوا، فاصله‌ی ویجت، padding کانتینر، قالب پیش‌فرض صفحه، selector عنوان | عرض کانتینر |
| Breakpoints | mobile, mobile-extra, tablet, tablet-extra, laptop, widescreen | ثابت |
| Lightbox | فعال، شمارنده، عنوان، رنگ‌ها | نیست |
| Page Transitions (Pro) | انیمیشن و preloader | نیست |
| Header/Footer | ساده، برای تم پیش‌فرض | — |
| Custom CSS | سراسری | — |

فونت پیش‌فرض Estedad؛ Google Fonts خارجی بارگذاری نشود، فونت محلی.

## 3. تنظیمات صفحه
title، status، تصویر شاخص، excerpt، layout (default / canvas / full width)، مخفی‌کردن عنوان، استایل body، Custom CSS.
