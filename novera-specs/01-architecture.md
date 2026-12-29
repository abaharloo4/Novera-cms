# معماری

## 1. سند (schema v3)
```json
{ "schema_version": 3, "type": "page", "meta": { "page_settings": {} },
  "sections": [ { "id": "a1b2c3d", "type": "container", "schema_version": 1, "label": "",
    "settings": {}, "style": {}, "classes": [], "children": [],
    "visibility": {}, "motion": {}, "meta": {}, "bindings": {}, "conditions": {} } ] }
```
- `type` سند: page, header, footer, single, archive, search, 404, popup, loop-item, section (قالب ذخیره‌شده).
- تنها تغییر نسبت به v2: `classes` و ساختار مقدارها در بند 2. Migrator باید v1 و v2 را بدون افت داده بالا بیاورد.
- محدودیت‌ها بماند: عمق 12، 5000 node، 2MB. **[بررسی]** صفحه‌ی واردشده از Elementor با container تودرتو از عمق 12 رد می‌شود یا نه.

## 2. مقدارها
| نوع | شکل |
|---|---|
| Responsive | `{"desktop": v, "tablet": v, "mobile": v}`؛ خالی = ارث از بزرگ‌تر |
| State | `{"normal": {}, "hover": {}, "active": {}, "focus": {}}` |
| Size | `{"size": 24, "unit": "px"}` — px, %, em, rem, vw, vh, custom |
| Box | `{"block_start","inline_end","block_end","inline_start","unit","linked"}` |
| Global | `{"$global": "color.primary"}` یا `{"$global": "type.secondary"}` |
| Binding | `{"$bind": "post.title", "fallback": ""}` |

جهت‌ها همیشه logical؛ `letter_spacing` برای متن فارسی حذف می‌شود.

## 3. کنترل‌ها
| کنترل | وضعیت |
|---|---|
| text, textarea, number, url, select, choose, slider, toggle, media, repeater | هست، تکمیل شود |
| richtext (ویرایشگر واقعی) | تکمیل |
| color (alpha + global), gradient, typography, dimensions, border, box_shadow, text_shadow, css_filter | جدید |
| background (classic, gradient, video, slideshow, overlay) | جدید |
| icon (کتابخانه + SVG آپلودی), gallery, link (URL, new tab, nofollow, attributes) | جدید |
| date_time, code, query, hidden, heading/divider در پنل, popover | جدید |

ویژگی‌های مشترک: `default`, `responsive`, `states`, `condition` (AND/OR), `dynamic`, `selectors` (نگاشت به CSS), `tab` (content/style/advanced), `section`.

## 4. قرارداد ویجت
```php
final class WidgetDefinition {
  string $type; string $label; string $category; string $icon; array $keywords;
  string $tier;            // free | pro
  array $controls;         // content + style
  array $parts;            // زیرعنصرهای قابل استایل: ['title' => '.nb-title']
  array $supports;         // children, dynamic, link
  Closure $renderer;       // فقط HTML امن
  array $assets;           // css/js مخصوص ویجت
  int $version; ?Closure $migrator;
  ?string $elementorType;  // برای import
}
```
- جایگزین توسعه‌یافته‌ی `BlockDefinition` است؛ افزونه‌ی شخص ثالث از همین استفاده می‌کند.
- Inspector کاملاً از `controls` ساخته می‌شود.
- تب Advanced مشترک است و در ویجت تکرار نمی‌شود.

## 5. تب Advanced مشترک
- Layout: margin, padding, width (default/full/inline/custom), align-self, order, grow/shrink, position (static/relative/sticky), z-index, CSS ID, CSS classes
- Motion (Pro): 05 بند 6
- Transform: rotate, translate, scale, skew, flip + hover
- Background و Border و Box-shadow (normal/hover)، transition
- Mask (شکل، اندازه، موقعیت)
- Responsive: مخفی در هر دستگاه، معکوس‌کردن ستون‌ها
- Attributes (Pro؛ allowlist، بدون `on*`)، Custom CSS (Pro؛ scoped و sanitize)
- Display Conditions (Pro)

`absolute/fixed` الان عمداً مسدود است. برای import و طراحی‌های المنتور لازم می‌شود. **تصمیم:** فقط داخل container با `overflow` مهارشده مجاز شود.

## 6. رندر
- سرور تنها منبع HTML است؛ canvas از `/render` می‌گیرد (فقط node تغییرکرده).
- CSS کامپایل‌شده، فقط برای ویجت‌های همان صفحه؛ JS هر ویجت فایل جدا و defer.
- محتوای پویا با slot و hydrate؛ محتوای مشروطِ مخفی اصلاً چاپ نشود و cache نشود.
- breakpointها از تنظیمات سایت خوانده شوند (الان ثابت‌اند). بعد از تغییر، همه‌ی CSSها دوباره ساخته شوند.
