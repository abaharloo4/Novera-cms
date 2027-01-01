# SPEC-014 — Theme Builder

قالب با بیلدر ساخته، با شرط ثبت و **روی سایت اعمال** شود.

| نوع | نسخه |
|---|---|
| header, footer, error-404 | رایگان (Core) |
| single (page, post, هر post type)، archive (blog, post type, taxonomy)، search | Pro |
| loop-item | Pro |
| product, product-archive, cart, checkout, account | فاز ۲: افزونه‌ی Commerce ثبت می‌کند |

| شناسه | نیاز |
|---|---|
| FR-TB-01 | registry نوع قالب، شرط و data source؛ افزونه بدون تغییر هسته اضافه کند |
| FR-TB-02 | include/exclude: کل سایت، نوع محتوا، مورد خاص، term، author، خانه |
| FR-TB-03 | اولویت: exclude مقدم؛ سپس priority؛ سپس specificity؛ تساوی = هشدار و تازه‌ترین |
| FR-TB-04 | بدون قالب منطبق، view تم فعلی بماند |
| FR-TB-05 | فقط قالب published؛ draft فقط پیش‌نمایش |
| FR-TB-06 | ویجت‌های پویا: site logo/title، منو، post title/content/excerpt/image/info، archive title، posts/loop + pagination |
| FR-TB-07 | با انقضای لایسنس قالب منتشرشده همچنان اعمال شود |
| FR-TB-08 | پیش‌نمایش با داده‌ی نمونه |

Constitution 2: در هسته هیچ نام یا جدول فروشگاهی نباشد.
