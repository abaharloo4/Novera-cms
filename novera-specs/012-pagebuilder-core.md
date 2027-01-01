# SPEC-012: Page Builder — Core (Document Model, Registry, Rendering)
Priority: M | Depends: 001, 011, 016 | Module: `PageBuilder`

## 1. هدف
صفحه‌ساز اختصاصی با کنترل کامل کاربر روی **تمام ظاهر و محتوای فروشگاه**: صفحات، قالب‌های محصول/دسته، سبد، Checkout، حساب کاربری، هدر/فوتر، پاپ‌آپ، ایمیل، پیامک، فاکتور. این Spec مدل سند و رندر را تعریف می‌کند. بقیه در SPEC-013 تا 015.

## 2. دامنه (Document Types)
FR-PBC-01 [M] هر سند Builder یکی از انواع است: `page`، `template` (محصول، دسته، برند، مقاله، جست‌وجو، سبد، Checkout، حساب، ۴۰۴)، `global_section` (Header، Footer، Mega Menu)، `component`، `popup`، `announcement`، `email`، `sms`(متنی)، `invoice`، `label`.

## 3. مدل سند
- FR-PBC-10 [M] سلسله‌مراتب: **Document → Section → Container → Block** (Block می‌تواند Children داشته باشد تا عمق مجاز).
- FR-PBC-11 [M] Layout واقعی **Grid/Flex** (جهت، ستون‌ها، Gap، Wrap، تراز، Order)؛ Absolute Positioning ممنوع (D-01) مگر Sticky/Fixed برای Blockهای مجاز.
- FR-PBC-12 [M] هر Node: `id`، `type`، `settings`، `style`، `responsive`، `visibility`، `bindings`، `conditions`، `children`، `schema_version`.
- FR-PBC-13 [M] **Breakpointها**: desktop (پایه)، tablet، mobile (Override‌ها؛ وراثت از بزرگ به کوچک).
- FR-PBC-14 [M] **State**‌ها: normal، hover، active، focus برای استایل.
- FR-PBC-15 [M] **ارجاع به Token** در Style (`{"$token":"color.primary"}`) تا تغییر سراسری ممکن باشد.

**نمونه JSON (schema_version 1)**
```json
{
  "schema_version": 1,
  "type": "template",
  "meta": { "template_for": "product" },
  "sections": [{
    "id": "s1", "type": "section",
    "style": { "padding": { "desktop": 48, "mobile": 20 }, "background": { "$token": "color.surface" } },
    "children": [{
      "id": "c1", "type": "container",
      "settings": { "layout": "grid", "columns": { "desktop": 2, "mobile": 1 }, "gap": 24 },
      "children": [
        { "id": "b1", "type": "product.gallery", "bindings": { "images": { "$bind": "product.media" } } },
        { "id": "b2", "type": "heading",
          "settings": { "level": 1 },
          "bindings": { "text": { "$bind": "product.title" } } },
        { "id": "b3", "type": "product.price", "conditions": { "all": [ { "type": "in_stock", "value": true } ] } },
        { "id": "b4", "type": "product.add_to_cart" }
      ]
    }]
  }]
}
```

## 4. Block Registry و SDK
- FR-PBC-20 [M] هر Block در Registry مرکزی: `type` یکتا (`namespace.name`)، نام، دسته، آیکون، **Settings Schema**، Validation، Renderer (PHP/Blade)، Editor Component، پشتیبانی Responsive، نسخه، Capabilityهای لازم.
- FR-PBC-21 [M] Inspector به‌صورت خودکار از Settings Schema ساخته می‌شود؛ نوع فیلدها: متن، عدد+واحد، رنگ/Token، تصویر/رسانه، لینک، انتخاب، Toggle، Repeater، منبع داده، Richtext، فونت، فاصله 4‌طرفه، Spacing/Border/Shadow.
- FR-PBC-22 [M] Block توسط ماژول، قالب یا افزونه ثبت می‌شود (Capability: `builder.blocks.register`).
- FR-PBC-23 [M] **Block SDK**: Schema واحد → Inspector + Renderer + Validation + مستندات خودکار؛ دستور Scaffold `make:block`.
- FR-PBC-24 [M] **Schema Version Migration**: هر Block Migrationهای ارتقای Settings دارد؛ اجرای خودکار هنگام بارگذاری/ذخیره؛ نسخه ناشناخته به‌صورت امن Fallback می‌شود.

**Blockهای نسخه ۱**
- عمومی [M]: Heading، Rich Text، Image، Button، Icon، Icon List، Divider، Spacer، Video (آپلود/آپارات/یوتیوب)، HTML امن، Embed امن.
- محتوایی [M]: Hero، Slider/Carousel، Banner، Testimonials، FAQ، Countdown، Newsletter، Tabs، Accordion، Modal، Map (Neshan)، Form (SPEC-011)، Blog Posts.
- فروشگاهی [M]: Product Grid/Carousel (Query)، Category Grid، Brand Grid، Product Title/Price/Gallery/Add-to-cart/Variation Selector/Stock/SKU/Meta/Tabs/Reviews/Related، Cart Summary، Checkout Fields، Account Blocks، Search Box، Mini-Cart.
- [V2]: Lottie، جدول مقایسه، Before/After، شمارنده آماری، Scroll Effects، Parallax.

## 5. رندر
- FR-PBC-30 [M] **Publish ← Compile**: اعتبارسنجی Schema، Sanitize، تولید «Render Tree» و HTML/CSS ایستا؛ ذخیره در کش مدیریت‌شده (D-18).
- FR-PBC-31 [M] Blockهای پویا (Query، سبد، قیمت، موجودی) در زمان درخواست رندر و با Fragment Cache به‌ازای Context (زبان، گروه مشتری، ...).
- FR-PBC-32 [M] **CSS تولیدشده فقط برای Blockهای استفاده‌شده** (Atomic/Scoped به‌ازای سند) + Critical CSS؛ بدون وابستگی به Tailwind در Runtime صفحات سازنده.
- FR-PBC-33 [M] خروجی HTML معنایی، ARIA پایه، تصاویر Lazy و `srcset`، RTL با Logical Properties.
- FR-PBC-34 [M] بازدیدکننده هرگز JSON خام را پردازش نمی‌کند؛ فقط خروجی کامپایل‌شده.
- FR-PBC-35 [M] بی‌اعتبارسازی کش هنگام Publish، تغییر Token، تغییر داده محصول (Dynamic Block) یا تعویض Theme.

## 6. ذخیره‌سازی (D-08)
`pages` (هویت)، `page_revisions` (JSON، نسخه، وضعیت draft/published، سازنده)، `builder_documents` (برای غیرصفحه‌ها)، `builder_components`، `builder_templates` (قانون اتصال)، `builder_global_sections`، `builder_compiled` (ارجاع کش).

## 7. NFR
- NFR-PBC-01 Compile صفحه ۵۰۰ Node < ۲ ثانیه.
- NFR-PBC-02 حداکثر عمق ۱۲، حداکثر ۵۰۰۰ Node، حداکثر حجم JSON ۲ مگابایت (قابل تنظیم).
- NFR-PBC-03 صفحه کامپایل‌شده بدون Block پویا بدون Query دیتابیس سرو می‌شود.

## 8. معیار پذیرش
- JSON نسخه قدیمی Block پس از ارتقای Block بدون خطا بارگذاری و ارتقا می‌یابد.
- Settings نامعتبر ذخیره/Publish را رد می‌کند و خطا را به Node مشخص نسبت می‌دهد.
- افزودن Block از افزونه بدون تغییر Core ظاهر می‌شود.
- صفحه Publish‌شده با Draft بعدی تغییر نمی‌کند.
