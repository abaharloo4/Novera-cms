# ویجت‌های Pro

بلاک‌های `pro.tabs`, `pro.accordion`, `pro.gallery`, `pro.map`, `pro.trust_badges`, `pro.testimonial` تکراری‌اند: با migrator به معادل رایگان تبدیل شوند. `pro.gallery` با migrator به `pro.gallery_pro` تبدیل شود.

## محتوای پویا و سایت

### `pro.posts` — Posts
- Elementor: `posts` | اولویت A | الان: `pro.posts_grid`
- محتوا: skin: cards/classic/full؛ columns, per page, image, title, excerpt, meta, read more؛ query (05 بند 4)؛ pagination
- استایل: card, image, title, meta, excerpt, button

### `pro.portfolio` — Portfolio
- Elementor: `portfolio` | اولویت B | الان: نیست
- محتوا: query, columns, masonry, filter bar
- استایل: item, overlay, title, filter
- رفتار: فیلتر کیبوردپذیر

### `pro.loop_grid` — Loop Grid
- Elementor: `loop-grid` | اولویت A | الان: نیست
- محتوا: loop template, query, columns, masonry, equal height, pagination/load more/infinite, nothing found
- استایل: gap, pagination
- رفتار: 05 بند 4

### `pro.loop_carousel` — Loop Carousel
- Elementor: `loop-carousel` | اولویت A | الان: نیست
- محتوا: template, query, slides, autoplay, arrows, dots
- استایل: arrows, dots, gap

### `pro.taxonomy_filter` — Taxonomy Filter
- Elementor: `taxonomy-filter` | اولویت B | الان: نیست
- محتوا: اتصال به loop، taxonomy، ترتیب
- استایل: item normal/hover/active
- رفتار: AJAX با URL قابل اشتراک

### `pro.nav_menu` — Menu (WordPress Menu)
- Elementor: `nav-menu` | اولویت A | الان: نیست
- محتوا: منو، layout افقی/عمودی/dropdown، align, pointer, submenu icon, breakpoint همبرگر
- استایل: menu item states, dropdown, toggle
- رفتار: ماژول Menus موجود

### `pro.mega_menu` — Mega Menu
- Elementor: `mega-menu` | اولویت B | الان: نیست
- محتوا: آیتم‌ها با container تودرتو، باز شدن hover/click، عرض محتوا
- استایل: bar, item, content
- رفتار: focus و Escape

### `pro.off_canvas` — Off-Canvas
- Elementor: `off-canvas` | اولویت B | الان: نیست
- محتوا: محتوای container، سمت، عرض، overlay, trigger
- استایل: panel, overlay, animation
- رفتار: focus trap

### `pro.search` — Search
- Elementor: `search, search-form` | اولویت A | الان: نیست
- محتوا: placeholder, button, live results, skin
- استایل: input, button, results
- رفتار: route جست‌وجوی موجود

### `pro.breadcrumbs` — Breadcrumbs
- Elementor: `breadcrumbs` | اولویت B | الان: نیست
- محتوا: separator, home label
- استایل: text, link
- رفتار: schema.org

### `pro.sitemap` — Sitemap
- Elementor: `sitemap` | اولویت C | الان: نیست
- محتوا: انواع محتوا و taxonomy، depth
- استایل: list, title

### `pro.toc` — Table of Contents
- Elementor: `table-of-contents` | اولویت A | الان: `pro.table_of_contents`
- محتوا: heading levels, include/exclude, marker, collapsible, sticky
- استایل: box, header, list states
- رفتار: id یکتای فارسی برای headingها


### `pro.gallery_pro` — Pro Gallery
- Elementor: `gallery` | اولویت B | الان: `pro.gallery` ساده
- محتوا: single/multiple galleries، layout: grid/justified/masonry، columns، filter bar، overlay title/description، lightbox
- استایل: image، overlay، title، filter

## Theme Elements

### `pro.site_logo` — Site Logo
- Elementor: `theme-site-logo` | اولویت A | الان: نیست
- محتوا: size, link
- استایل: مثل image
- رفتار: dynamic از Site Identity

### `pro.site_title` — Site Title
- Elementor: `theme-site-title` | اولویت A | الان: نیست
- محتوا: tag, link
- استایل: مثل heading

### `pro.page_title` — Page Title
- Elementor: `theme-page-title` | اولویت A | الان: نیست
- محتوا: tag, link
- استایل: مثل heading

### `pro.post_title` — Post Title
- Elementor: `theme-post-title` | اولویت A | الان: نیست
- محتوا: tag, link
- استایل: مثل heading

### `pro.archive_title` — Archive Title
- Elementor: `theme-archive-title` | اولویت A | الان: نیست
- محتوا: include context, tag
- استایل: مثل heading

### `pro.post_excerpt` — Post Excerpt
- Elementor: `theme-post-excerpt` | اولویت A | الان: نیست
- محتوا: length
- استایل: typography

### `pro.post_content` — Post Content
- Elementor: `theme-post-content` | اولویت A | الان: نیست
- محتوا: —
- استایل: typography, link
- رفتار: در single اجباری؛ recursion مسدود

### `pro.featured_image` — Featured Image
- Elementor: `theme-post-featured-image` | اولویت A | الان: نیست
- محتوا: size, fallback, caption, link
- استایل: مثل image

### `pro.author_box` — Author Box
- Elementor: `author-box` | اولویت B | الان: نیست
- محتوا: منبع، avatar, name, bio, archive link, layout
- استایل: avatar, name, bio, button

### `pro.post_info` — Post Info
- Elementor: `post-info` | اولویت A | الان: نیست
- محتوا: repeater: author, date (شمسی), time, comments, terms, custom
- استایل: list, icon, text

### `pro.post_navigation` — Post Navigation
- Elementor: `post-navigation` | اولویت B | الان: نیست
- محتوا: label, title, arrows, same term
- استایل: label, title, arrow, border
- رفتار: RTL

### `pro.post_comments` — Post Comments
- Elementor: `post-comments` | اولویت B | الان: نیست
- محتوا: skin تم
- استایل: form, list
- رفتار: مدل دیدگاه موجود، UI ندارد


## بازاریابی و تعاملی

### `pro.form` — Form
- Elementor: `form` | اولویت A | الان: `pro.form` و `form`
- محتوا: 05 بند 5
- استایل: label, field, button, messages

### `pro.login` — Login
- Elementor: `login` | اولویت A | الان: نیست
- محتوا: labels, remember, lost password, register, redirect
- استایل: label, field, button
- رفتار: guard `member`، throttle

### `pro.slides` — Slides
- Elementor: `slides` | اولویت A | الان: `pro.slider` فقط متن
- محتوا: repeater: background, heading, text, button, link؛ height, transition, autoplay
- استایل: slide, title, description, button, navigation
- رفتار: اولین تصویر بدون lazy

### `pro.animated_headline` — Animated Headline
- Elementor: `animated-headline` | اولویت B | الان: هست
- محتوا: style: highlight/rotate؛ before, animated, after؛ shape, duration
- استایل: shape, headline, animated
- رفتار: حروف فارسی تکه نشوند؛ reduced-motion

### `pro.price_list` — Price List
- Elementor: `price-list` | اولویت B | الان: هست
- محتوا: repeater: title, price, description, image, link
- استایل: title, price, separator, image
- رفتار: تومان و ارقام فارسی

### `pro.price_table` — Price Table
- Elementor: `price-table` | اولویت A | الان: `pro.pricing_table` ناقص
- محتوا: title, price, sale, currency, period, features, button, ribbon
- استایل: header, price, features, footer, ribbon

### `pro.flip_box` — Flip Box
- Elementor: `flip-box` | اولویت B | الان: نیست
- محتوا: front/back (icon, image, title, text, button), effect, direction
- استایل: هر دو رو
- رفتار: لمس و کیبورد

### `pro.call_to_action` — Call to Action
- Elementor: `call-to-action` | اولویت A | الان: هست
- محتوا: skin, image, title, description, button, ribbon, hover effect
- استایل: box, image, content, button, ribbon

### `pro.media_carousel` — Media Carousel
- Elementor: `media-carousel` | اولویت B | الان: نیست
- محتوا: carousel/slideshow/coverflow، image/video، lightbox
- استایل: slides, navigation, lightbox

### `pro.testimonial_carousel` — Testimonial Carousel
- Elementor: `testimonial-carousel` | اولویت A | الان: `pro.testimonial` تکی
- محتوا: repeater: content, image, name, title؛ skin, layout
- استایل: slide, content, image, navigation

### `pro.reviews` — Reviews
- Elementor: `reviews` | اولویت C | الان: نیست
- محتوا: repeater: rating, متن، نویسنده، منبع
- استایل: card, header, rating
- رفتار: فقط نظر واقعی واردشده

### `pro.nested_carousel` — Carousel (nested)
- Elementor: `nested-carousel` | اولویت B | الان: نیست
- محتوا: هر اسلاید container
- استایل: slide, navigation

### `pro.countdown` — Countdown
- Elementor: `countdown` | اولویت A | الان: هست (بدون JS)
- محتوا: due date یا evergreen، نمایش واحدها، labels، expire action
- استایل: box, digits, labels
- رفتار: تاریخ شمسی؛ مرجع ساعت سرور

### `pro.share_buttons` — Share Buttons
- Elementor: `share-buttons` | اولویت B | الان: نیست
- محتوا: repeater شبکه‌ها، view, skin, shape, target URL
- استایل: button, spacing
- رفتار: بدون اسکریپت خارجی

### `pro.blockquote` — Blockquote
- Elementor: `blockquote` | اولویت B | الان: نیست
- محتوا: skin, content, author, دکمه‌ی اشتراک
- استایل: content, author, button

### `pro.template` — Template
- Elementor: `template` | اولویت A | الان: نیست
- محتوا: انتخاب قالب ذخیره‌شده
- استایل: —
- رفتار: cycle مسدود

### `pro.lottie` — Lottie
- Elementor: `lottie` | اولویت C | الان: نیست
- محتوا: JSON فایل، trigger, loop, speed, reverse, link
- استایل: size, opacity, filters
- رفتار: player محلی؛ validate فایل

### `pro.code_highlight` — Code Highlight
- Elementor: `code-highlight` | اولویت C | الان: نیست
- محتوا: language, code, line numbers, copy, highlight lines
- استایل: theme, height, font
- رفتار: همیشه LTR

### `pro.video_playlist` — Video Playlist
- Elementor: `video-playlist` | اولویت C | الان: نیست
- محتوا: repeater ویدئو و بخش‌ها، تب‌ها
- استایل: player, list, tabs
- رفتار: شامل آپارات

### `pro.hotspot` — Hotspot
- Elementor: `hotspot` | اولویت C | الان: نیست
- محتوا: image، repeater نقطه: position, label, tooltip, link
- استایل: image, point, tooltip, animation

### `pro.progress_tracker` — Progress Tracker
- Elementor: `progress-tracker` | اولویت C | الان: نیست
- محتوا: linear/circular، کل صفحه یا selector، درصد
- استایل: bar, background, text


## خدمات خارجی (اولویت C، اسکریپت فقط بعد از رضایت کاربر)

### `pro.paypal_button` — PayPal Button
- Elementor: `paypal-button` | اولویت C | الان: نیست
- محتوا: account, type, amount, currency
- استایل: button

### `pro.stripe_button` — Stripe Button
- Elementor: `stripe-button` | اولویت C | الان: نیست
- محتوا: product, price, keys (secret رمز)
- استایل: button

### `pro.facebook_button` — Facebook Button
- Elementor: `facebook-button` | اولویت C | الان: نیست
- محتوا: like/recommend, layout, URL
- استایل: color scheme

### `pro.facebook_comments` — Facebook Comments
- Elementor: `facebook-comments` | اولویت C | الان: نیست
- محتوا: URL, count, order
- استایل: —

### `pro.facebook_embed` — Facebook Embed
- Elementor: `facebook-embed` | اولویت C | الان: نیست
- محتوا: post/video/comment, URL
- استایل: —

### `pro.facebook_page` — Facebook Page
- Elementor: `facebook-page` | اولویت C | الان: نیست
- محتوا: URL, tabs, height, header
- استایل: —

## فروشگاهی — فاز ۲ پروژه (فقط ثبت در فهرست)

این‌ها در افزونه‌ی Commerce ساخته می‌شوند؛ هسته فقط باید ثبت ویجت، data source `product`، template type و import placeholder را ممکن کند.

| ویجت |
|---|
| product-title |
| product-images |
| product-price |
| add-to-cart |
| product-rating |
| product-stock |
| product-meta |
| product-content |
| short-description |
| product-data-tabs |
| additional-information |
| product-breadcrumbs |
| product-related |
| upsells |
| products |
| custom-add-to-cart |
| product-categories |
| menu-cart |
| cart page |
| checkout page |
| my-account page |
| purchase-summary |
| notices |
| archive-products |
| archive-description |
