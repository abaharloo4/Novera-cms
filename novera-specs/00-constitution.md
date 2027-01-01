# Novera Commerce — Constitution

اصول غیرقابل‌مذاکره پروژه. هر Spec، Plan و Task باید با این اصول سازگار باشد. تغییر هر اصل فقط با ADR جدید.

## قراردادهای نام‌گذاری Spec
- شناسه نیازمندی: `FR-<MODULE>-<NN>` (مثال: `FR-ORD-07`). نیازمندی غیرعملکردی: `NFR-<MODULE>-<NN>`. قانون کسب‌وکار: `BR-<MODULE>-<NN>`.
- برچسب اولویت: **[M]** = نسخه ۱ (MVP) ، **[V2]** = نسخه ۲ ، **[V3]** = نسخه ۳ به بعد.
- واژگان: MUST = الزامی، SHOULD = توصیه‌شده، MAY = اختیاری.
- هر Task و Commit باید به حداقل یک شناسه FR ارجاع بدهد.

## اصول معماری
1. **Modular Monolith**: هر ماژول مسئولیت مشخص و قرارداد عمومی (Contracts, Events) دارد. وابستگی چرخه‌ای ممنوع. Architecture Test اجباری است.
2. **منطق کسب‌وکار فقط در Application Service / Domain Service / Value Object**. Controller، Blade، Livewire، Filament و Page Builder فقط لایه نمایش‌اند.
3. **برابری پنل و API**: پنل مدیریت، Storefront و API از Application Serviceهای یکسان استفاده می‌کنند.
4. **Eloquent فقط لایه Persistence است** و قوانین در Action/Domain Service/Value Object قرار می‌گیرند (ADR-D04).
5. **Persian-first**: پیش‌فرض fa و RTL؛ en پشتیبانی ثانویه. هیچ متن UI در کد Hardcode نمی‌شود.

## اصول مالی و داده
6. **Money**: مبالغ فقط Integer (BIGINT به ریال). نرخ‌ها (مالیات، تبدیل) فقط Decimal با Scale ثابت. Float ممنوع.
7. **Snapshot**: سفارش، قیمت، آدرس، نام محصول و مالیات در لحظه ثبت ذخیره می‌شوند و بعداً تغییر نمی‌کنند.
8. **Immutability**: تراکنش پرداخت، Stock Movement، دفتر کیف پول و Audit Log فقط Append هستند.
9. **موجودی** فقط از طریق Stock Movement تغییر می‌کند. رزرو اتمیک (قفل ردیف یا Update شرطی) و دارای انقضا است.
10. **Idempotency** برای همه عملیات حساس (ثبت سفارش، Callback، بازپرداخت، شارژ کیف پول، Webhook).
11. **زمان**: ذخیره UTC میلادی؛ تبدیل شمسی فقط در ورودی/نمایش.
12. **Database Portability**: MySQL 8.0.16+، PostgreSQL 14+، MariaDB LTS. بدون ENUM، بدون وابستگی به JSONB، بدون SQL اختصاصی در Core. وضعیت‌ها String + Constraint.
13. **کش هرگز منبع حقیقت** موجودی یا مالی نیست.

## اصول اکوسیستم
14. **همه‌چیز Registry-محور**: Block، درگاه، Provider پیامک/ارسال/جست‌وجو، گزارش، کانال اعلان و ... از Registry مرکزی ثبت می‌شوند.
15. **قالب از منطق تجاری جدا است** و فقط از ViewModel داده می‌گیرد.
16. **Page Builder هیچ کد PHP/JS دلخواهی را برای کاربر عادی اجرا نمی‌کند.** خروجی همیشه Sanitized است.
17. **افزونه PHP مورداعتماد است**؛ ولی Capabilityهای اعلام‌شده در نقاط ورود پلتفرم enforce می‌شوند و نصب افزونه امضا‌نشده هشدار دارد.
18. **هسته بدون سرویس مرکزی کار می‌کند**؛ لایسنس، آپدیت و Marketplace سرویس اختیاری‌اند.

## کیفیت و امنیت
19. **Secure by default**: CSRF/XSS/SQLi، Rate Limit، Audit، Upload امن، رمزنگاری Secretها، Secure Headers.
20. **تست**: Pest/PHPUnit. تست‌های مالی، موجودی هم‌زمان، پرداخت و امنیت اجباری‌اند. CI روی MySQL و PostgreSQL.
21. **Observability**: هر خطا و رویداد مهم لاگ و قابل ردیابی است. Health Check داخلی.
22. **دسترس‌پذیری و ریسپانسیو**: Mobile-first، WCAG AA هدف خروجی Storefront.

## هاستینگ
23. **هاست اشتراکی یک «پروفایل پشتیبانی‌شده» است، نه قید طراحی.** قابلیت‌ها بر اساس نیاز محصول طراحی می‌شوند. هر قابلیتی که به Worker دائمی/Redis نیاز دارد باید حالت جایگزین Cron/Database Queue داشته باشد یا صریحاً «نیازمند VPS» اعلام شود (ADR-D14).

## Definition of Done
- Spec، FR مربوطه و معیار پذیرش به‌روز است.
- تست‌های واحد و Feature، و برای مالی/امنیتی Integration، سبز است (MySQL و PostgreSQL).
- Migration برگشت‌پذیر یا Backup-safe است.
- متن‌ها ترجمه‌پذیر، RTL بررسی‌شده، Permission تعریف‌شده.
- Audit Log و Event/Hook مربوطه ثبت شده، مستندات توسعه‌دهنده به‌روز است.
