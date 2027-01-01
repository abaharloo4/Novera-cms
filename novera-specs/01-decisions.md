# تصمیم‌های قطعی (ADR تکمیلی)

این سند تناقض‌ها و موارد باز PRD/TAD نسخه ۱.۰ را می‌بندد. جایی که با TAD اختلاف دارد، این سند ارجح است.

## الف) سه تصمیم اصلی صفحه‌ساز

### D-01 سطح آزادی طراحی
**تصمیم:** مدل **Section ← Container ← Block** با Layout واقعی **Grid/Flex** (ستون، فاصله، تراز، Wrap). Canvas آزاد مطلق (Absolute Positioning) در نسخه ۱ وجود ندارد.
**دلیل:** ریسپانسیو، RTL، دسترس‌پذیری و Performance در Canvas آزاد قابل تضمین نیست. کنترل کامل کاربر از طریق استایل قدرتمند، Custom CSS (نقش مجاز) و Block سفارشی تأمین می‌شود.
**پیامد:** هر Block فقط در جریان Layout قرار می‌گیرد؛ «Overlay/Position» به‌صورت تنظیم محدود (Sticky، Fixed در موارد مشخص مثل پاپ‌آپ و نوار اعلان) مجاز است.

### D-02 رابطه Theme و Page Builder
**تصمیم:** لایه‌های Override با اولویت صعودی:
1. Theme Default (Tokens + Templateهای پیش‌فرض + View + Blockهای قالب)
2. Site Customization (Tokens سراسری، Global Sections، Templateهای کاربر)
3. Page/Template-level Override (تنظیم همان صفحه)

**قاعده:** Theme فقط «بسته پیش‌فرض» است و منطق تجاری ندارد؛ هر چه Theme دارد کاربر می‌تواند در Page Builder Override کند. با تعویض قالب، Customizationهای کاربر که به Tokenهای استاندارد وصل‌اند حفظ می‌شوند.

### D-03 Dynamic Content از MVP
**تصمیم:** Data Binding، Query/Loop، Display Conditions و Template Builder در **نسخه ۱** هستند.
**دلیل:** افزودن بعدی، Schema JSON صفحات را می‌شکند. از `schema_version: 1` فیلدهای `bindings` و `conditions` در مدل سند وجود دارند.

## ب) رفع تناقض‌ها

| ID | موضوع | تصمیم |
|---|---|---|
| D-04 | Entity یا Eloquent | Eloquent فقط Persistence. قوانین در Action/Domain Service/Value Object. لایه Mapper جدا نداریم. |
| D-05 | Permission افزونه | PHP بدون Sandbox و مورداعتماد. Capabilityهای اعلام‌شده (Hook، API Scope، منوی ادمین، Block، Provider) در Registry enforce و هنگام نصب نمایش داده می‌شوند. |
| D-06 | ایزولاسیون Theme | از طریق ViewModel، Blade Directiveهای مجاز و Architecture Test. مرز امنیتی نیست. |
| D-07 | سرویس مرکزی | هسته آفلاین کار می‌کند. «Novera Cloud» اختیاری: لایسنس، آپدیت، Marketplace، الگوهای آماده. |
| D-08 | جدول صفحه | یک جدول `pages` (هویت/Slug/نوع/وضعیت) + `page_revisions` (JSON نسخه‌دار). `builder_pages` حذف. `builder_blocks` تبدیل به `builder_components` (کامپوننت قابل استفاده مجدد). Blockها فقط در Registry کد. |
| D-09 | Redirect تکراری | فقط `redirects` در ماژول SEO. Content از آن استفاده می‌کند. |
| D-10 | Money | BIGINT ریال. Decimal فقط برای نرخ‌ها با Scale ثابت. `Money` تنها Value Object مالی. |
| D-11 | وضعیت سفارش | سه محور مستقل: `order_status`، `payment_status`، `fulfillment_status`. State Machine در کد با جدول Transition مجاز و تاریخچه. |
| D-12 | مالیات | سیاست قابل تنظیم: قیمت با/بدون مالیات؛ محاسبه روی هر ردیف و گرد کردن با سیاست ثابت؛ ثبت جدا برای هر ردیف در Snapshot. |
| D-13 | ترکیب تخفیف‌ها | اولویت + پرچم Exclusive + ترتیب قطعی؛ خروجی «Price Breakdown» قابل توضیح. |
| D-14 | هاستینگ | هاست اشتراکی یک پروفایل است نه قید. حالت Cron/DB Queue برای هر قابلیت حیاتی؛ قابلیت‌های سنگین (مثل Webhook حجیم) ممکن است «نیازمند Worker» باشند. |
| D-15 | Multi-store | در نسخه ۱ ساخته نمی‌شود. ممنوعیت Singleton سراسری و Config ثابت در Core تا مهاجرت بعدی ممکن بماند. |
| D-16 | تقسیم پنل | Filament برای CRUD. UI اختصاصی برای Page Builder، داشبورد، Checkout Designer، Installer و ابزار پیشرفته قیمت/انبار. |
| D-17 | فناوری Builder | Canvas در iframe با اپ TypeScript (Vite) مستقل؛ Livewire فقط میزبان صفحه و ذخیره/اتصال به API داخلی. جزئیات Framework در Plan. |
| D-18 | رندر صفحه | هنگام Publish به «Render Tree» و HTML/CSS ایستا کامپایل و کش می‌شود. Blockهای پویا در زمان درخواست با Fragment Cache رندر می‌شوند. بازدیدکننده هرگز JSON خام را رندر نمی‌کند. |
| D-19 | کیف پول | دفتر Append-only (Ledger)؛ مانده از جمع دفتر محاسبه و Cache می‌شود؛ منبع حقیقت دفتر است. |
| D-20 | فاکتور | شماره‌گذاری پیوسته بدون شکاف با جدول Sequence قفل‌شده؛ اتصال به سامانه مودیان از طریق `TaxAuthorityProvider`. |
| D-21 | PDF فارسی | قرارداد `PdfRenderer`؛ موتور پیش‌فرض با پشتیبانی کامل RTL/Shaping (مثل mPDF). |
| D-22 | جست‌وجو و غلط‌یابی | DB Provider با نرمال‌سازی و Autocomplete. غلط‌یابی/Typo Tolerance و Synonym در Meilisearch Provider (V2) چون قابلیت‌های DB قابل حمل نیستند. |
| D-23 | Collation | Collation فارسی در MySQL (`utf8mb4_unicode_ci`) و PostgreSQL (ICU) در تست‌های سازگاری ثبت شود؛ مرتب‌سازی حساس در لایه برنامه ممکن است. |
| D-24 | API-first | Storefront و پنل از Application Service؛ API عمومی لایه نمایش دیگری روی همان سرویس‌ها. |

## ج) آنچه عمداً حذف شد
- AI برای ساخت بخش، Heatmap/Scroll Depth، شخصی‌سازی رفتاری (تصمیم کاربر).
- Marketplace چندفروشنده، اپ موبایل، CRM پیشرفته، حسابداری کامل (خارج از محدوده PRD).
