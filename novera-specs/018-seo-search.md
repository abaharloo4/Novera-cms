# SPEC-018: SEO & Search
Priority: M | Depends: 002, 011, 025 | Modules: `SEO`, `Search`

## 1. هدف
سئوی فنی کامل برای فروشگاه فارسی و جست‌وجوی داخلی دقیق با نرمال‌سازی فارسی و معماری Provider.

## 2. SEO
- FR-SEO-01 [M] Meta Title/Description، Canonical، Open Graph، Twitter Cards برای محصول، دسته، برند، صفحه، مقاله؛ قالب پیش‌فرض با متغیر (`{product.title} | {store.name}`).
- FR-SEO-02 [M] XML Sitemap (Index + چند فایل، `lastmod`)، Robots.txt قابل ویرایش، Ping خودکار.
- FR-SEO-03 [M] **Schema.org**: Product (قیمت، موجودی، امتیاز)، Breadcrumb، Organization، WebSite+SearchAction، Article، FAQ (از Block FAQ)، ItemList.
- FR-SEO-04 [M] **Breadcrumb خودکار** (Block و Schema).
- FR-SEO-05 [M] **Redirect 301/302** (جدول واحد `redirects`): ایجاد خودکار هنگام تغییر Slug/حذف، Import/Export CSV، تشخیص حلقه/زنجیره، لاگ ۴۰۴ و پیشنهاد Redirect.
- FR-SEO-06 [M] مدیریت Slug/URL: Slug فارسی (Unicode) یا Transliterate (تنظیم)، الگوی URL، یکتایی هر زبان، حذف Stop-word اختیاری.
- FR-SEO-07 [M] کنترل Index/Noindex (سراسری، نوع محتوا، صفحه، فیلترها/صفحه‌بندی)، Canonical برای صفحات فیلتر.
- FR-SEO-08 [M] **Hreflang** برای fa/en و x-default.
- FR-SEO-09 [V2] **تحلیل سئو هنگام ویرایش** (طول عنوان، کلمه کلیدی، Alt، لینک داخلی).
- FR-SEO-10 [V2] فید محصول (SPEC-010)، Schema محصولات مرتبط، Open Graph تصویر تولیدشده.
- FR-SEO-11 [M] صفحات دسته/برند/فیلتر SEO مستقل.
- FR-SEO-12 [M] Meta و Schema Block-aware: Page Builder Meta سند را تولید می‌کند و Override ممکن است.

## 3. Search (D-22)
- FR-SRC-01 [M] قرارداد `SearchProvider`: `index`، `remove`، `search`، `suggest`، `facets`؛ Providerها: `DatabaseSearchProvider` (پیش‌فرض)، `MeilisearchProvider` [V2].
- FR-SRC-02 [M] **نرمال‌سازی فارسی** هنگام Index و جست‌وجو: ی/ي، ک/ك، اعراب و کشیده، ارقام فارسی/عربی/لاتین، نیم‌فاصله/فاصله، Stop-wordهای فارسی.
- FR-SRC-03 [M] فیلدها: عنوان، SKU، برند، دسته، ویژگی، توضیح کوتاه؛ **وزن‌دهی** (SKU/عنوان بالاتر).
- FR-SRC-04 [M] **Autocomplete** (محصول، دسته، برند، عبارت پرتکرار) با Debounce و Cache.
- FR-SRC-05 [M] جست‌وجو در پنل مدیریت (محصول، سفارش با شماره/موبایل/نام/رهگیری، مشتری).
- FR-SRC-06 [M] **Facet/فیلتر** (دسته، برند، قیمت، ویژگی، موجود/تخفیف‌دار) و مرتب‌سازی؛ شمارنده نتایج.
- FR-SRC-07 [V2] **اصلاح غلط تایپی، Synonym، جست‌وجوی تقریبی** از طریق Meilisearch Provider.
- FR-SRC-08 [V2] **آنالیتیکس جست‌وجو**: عبارت‌های بدون نتیجه، پرتکرارها، نرخ کلیک.
- FR-SRC-09 [V3] جست‌وجوی صوتی/تصویری.

## 4. قوانین
- BR-SEO-01 هر URL منتشرشده یک Canonical یکتا دارد.
- BR-SEO-02 صفحات Draft/Noindex در Sitemap نمی‌آیند.
- BR-SEO-03 Provider جست‌وجو قابل تعویض بدون تغییر در Controller/Block؛ Reindex در Queue.
- BR-SRC-01 جست‌وجو منطق قیمت/موجودی را تکرار نمی‌کند؛ فقط شناسه‌ها را برمی‌گرداند و نمایش از Catalog می‌آید.
- BR-SRC-02 در Database Provider از قابلیت‌های اختصاصی DB (مثل FULLTEXT/Trigram) فقط پشت قرارداد و با Fallback قابل حمل استفاده شود.

## 5. داده
`seo_metadata`، `redirects`، `redirect_hits`، `not_found_log`، `sitemap_settings`، `search_index`(Database Provider)، `search_queries`، `search_synonyms`.

## 6. معیار پذیرش
- جست‌وجوی «کیف‌پول»، «كيف پول» و «کیفپول» (ی/ک/نیم‌فاصله) نتیجه یکسان می‌دهد.
- تغییر Slug محصول Redirect 301 می‌سازد و حلقه ایجاد نمی‌شود.
- Product Schema در Google Rich Results Test معتبر است (قیمت به واحد پایه صحیح).
- تعویض Provider به Meilisearch بدون تغییر Block جست‌وجو.
