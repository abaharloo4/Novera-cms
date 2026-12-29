# Layout و ویجت‌های رایگان

تب Advanced مشترک (01 بند 5) همه‌ی ویجت‌ها را پوشش می‌دهد. `form` و `aparat` موجود: 00 تصمیم 1 و ویجت `video`.
اولویت: A برای انتشار اول، B بعدی، C آخر.

## Layout

### `container` — Container (Flexbox)
- Elementor: `container` | اولویت A | الان: هست
- محتوا: boxed/full width, content width, min height, HTML tag, link, direction, wrap, justify, align, gap, overflow
- استایل: background, overlay, border, radius, shadow, shape divider بالا/پایین
- رفتار: تودرتو؛ sticky در Pro

### `grid` — Grid Container
- Elementor: `container (container_type=grid)` | اولویت A | الان: بخشی در container
- محتوا: columns, rows, auto flow, gap, justify/align items
- استایل: مثل container

### `section` — Section/Column (قدیمی)
- Elementor: `section, column` | اولویت B | الان: هست
- محتوا: layout, structure, column size, gap
- استایل: مثل container
- رفتار: فقط سازگاری و import؛ در پنل ویجت نمایش داده نشود


## پایه

### `heading` — Heading
- Elementor: `heading` | اولویت A | الان: هست
- محتوا: title (dynamic), link, HTML tag, size
- استایل: typography, color, stroke, text shadow, blend mode

### `rich_text` — Text Editor
- Elementor: `text-editor` | اولویت A | الان: هست
- محتوا: richtext، drop cap، ستون‌بندی
- استایل: typography, color, link color, paragraph spacing
- رفتار: HTML پاک‌سازی شود

### `image` — Image
- Elementor: `image` | اولویت A | الان: هست
- محتوا: media, resolution, caption, link, lightbox
- استایل: width, max-width, height, object-fit, opacity, filters, border, shadow, caption
- رفتار: srcset و lazy

### `video` — Video
- Elementor: `video` | اولویت A | الان: هست (+ `aparat` جدا، ادغام شود)
- محتوا: source: self, آپارات, YouTube, Vimeo؛ start/end, autoplay, mute, loop, controls, poster, lightbox
- استایل: aspect ratio, filters, play icon, overlay
- رفتار: بارگذاری iframe با کلیک؛ Dailymotion و VideoPress اولویت C

### `button` — Button
- Elementor: `button` | اولویت A | الان: هست
- محتوا: text, link, size, icon, icon position, button ID
- استایل: typography, text/background normal+hover, border, padding

### `divider` — Divider
- Elementor: `divider` | اولویت A | الان: هست
- محتوا: style, weight, width, align, متن یا آیکون وسط
- استایل: color, gap, اندازه‌ی آیکون

### `spacer` — Spacer
- Elementor: `spacer` | اولویت A | الان: هست
- محتوا: space (responsive)
- استایل: —

### `map` — Maps
- Elementor: `google_maps` | اولویت A | الان: هست
- محتوا: آدرس یا lat/lng، zoom، height، provider: نشان یا OSM یا Google
- استایل: filters, border
- رفتار: بدون کلید هم خطا ندهد

### `icon` — Icon
- Elementor: `icon` | اولویت A | الان: هست
- محتوا: icon, view (default/stacked/framed), shape, link
- استایل: color, size, padding, rotate, hover


## عمومی

### `image_box` — Image Box
- Elementor: `image-box` | اولویت A | الان: هست
- محتوا: image, title, description, link, position, title tag
- استایل: image, title, content, spacing, hover

### `icon_box` — Icon Box
- Elementor: `icon-box` | اولویت A | الان: هست
- محتوا: icon, view, title, description, link, position
- استایل: icon, title, content, spacing

### `rating` — Rating
- Elementor: `rating, star-rating` | اولویت B | الان: `star_rating` هست
- محتوا: scale 5/10, value, icon, title
- استایل: size, spacing, marked/unmarked color
- رفتار: schema.org

### `gallery` — Basic Gallery
- Elementor: `image-gallery` | اولویت A | الان: هست
- محتوا: images, columns, size, link, order, lightbox
- استایل: gap, border, caption

### `image_carousel` — Image Carousel
- Elementor: `image-carousel` | اولویت A | الان: نیست
- محتوا: images, slides to show/scroll, arrows, dots, autoplay, pause, speed, infinite
- استایل: arrows, dots, image, spacing
- رفتار: RTL و کیبورد و swipe

### `icon_list` — Icon List
- Elementor: `icon-list` | اولویت A | الان: هست
- محتوا: repeater: text, icon, link؛ layout عمودی/افقی؛ divider
- استایل: spacing, icon, text, divider

### `counter` — Counter
- Elementor: `counter` | اولویت B | الان: هست
- محتوا: start, end, duration, prefix, suffix, separator, title
- استایل: number, title
- رفتار: شروع هنگام دیده‌شدن؛ ارقام فارسی

### `progress` — Progress Bar
- Elementor: `progress` | اولویت B | الان: هست
- محتوا: title, percent, type, inner text, show percent
- استایل: bar, background, height, radius, text

### `testimonial` — Testimonial
- Elementor: `testimonial` | اولویت B | الان: هست
- محتوا: content, image, name, job, link, image position
- استایل: content, image, name, job

### `tabs` — Tabs
- Elementor: `tabs, nested-tabs` | اولویت A | الان: هست (بدون nesting)
- محتوا: repeater عنوان + محتوای تودرتو، direction, justify, breakpoint آکاردئونی
- استایل: tab normal/hover/active, content
- رفتار: محتوای هر تب container است

### `accordion` — Accordion
- Elementor: `accordion, nested-accordion` | اولویت A | الان: هست (بدون nesting)
- محتوا: repeater، محتوای تودرتو، icon, open first, one open, FAQ schema
- استایل: item, title, icon, content
- رفتار: details/summary

### `toggle` — Toggle
- Elementor: `toggle` | اولویت B | الان: هست
- محتوا: مثل accordion، چند مورد هم‌زمان باز
- استایل: مثل accordion

### `social_icons` — Social Icons
- Elementor: `social-icons` | اولویت A | الان: هست
- محتوا: repeater: network (ایتا، بله، روبیکا، تلگرام، اینستاگرام…)، link؛ shape, columns
- استایل: color official/custom, size, padding, gap, hover

### `alert` — Alert
- Elementor: `alert` | اولویت B | الان: هست
- محتوا: type, title, description, dismiss
- استایل: background, border, title, description

### `audio` — Audio / SoundCloud
- Elementor: `audio` | اولویت C | الان: نیست
- محتوا: فایل یا URL، autoplay، گزینه‌های player
- استایل: player
- رفتار: اول فایل محلی

### `shortcode` — Shortcode
- Elementor: `shortcode` | اولویت B | الان: نیست
- محتوا: کد
- استایل: —
- رفتار: معادل Novera: فقط shortcodeهای ثبت‌شده‌ی افزونه‌ها

### `safe_html` — HTML
- Elementor: `html` | اولویت B | الان: هست
- محتوا: code
- استایل: —
- رفتار: بدون permission جدا، اسکریپت حذف شود

### `menu_anchor` — Menu Anchor
- Elementor: `menu-anchor` | اولویت A | الان: هست
- محتوا: ID
- استایل: —

### `sidebar` — Sidebar
- Elementor: `sidebar` | اولویت C | الان: نیست
- محتوا: انتخاب ناحیه‌ی ابزارک تم
- استایل: title, text, link
- رفتار: نیاز به API ناحیه‌ی ابزارک در تم

### `read_more` — Read More
- Elementor: `read-more` | اولویت C | الان: نیست
- محتوا: متن لینک
- استایل: typography, color
- رفتار: فقط داخل نوشته

### `text_path` — Text Path
- Elementor: `text-path` | اولویت C | الان: نیست
- محتوا: text, path type, link, show path
- استایل: text, path, rotation, start point
- رفتار: SVG؛ اتصال حروف فارسی تست شود

### `embed` — Embed
- Elementor: `—` | اولویت B | الان: هست
- محتوا: URL از allowlist
- استایل: size, border
- رفتار: اختصاصی Novera

### `trust_badges` — Trust Badges
- Elementor: `—` | اولویت B | الان: هست
- محتوا: repeater نشان اعتماد (اینماد و …)
- استایل: size, gap
- رفتار: اختصاصی Novera
