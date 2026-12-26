# Novera Commerce — Spec Pack (v1.1)

مجموعه Spec برای GitHub Spec Kit. ورودی‌ها: PRD v1.0 و TAD v1.0. جایی که با آن‌ها اختلاف دارد، `01-decisions.md` ارجح است.

## ترتیب خواندن
1. `00-constitution.md` — اصول غیرقابل‌مذاکره و قراردادهای نام‌گذاری
2. `01-decisions.md` — تصمیم‌های D-01…D-24 (سه تصمیم صفحه‌ساز + رفع تناقض‌ها)
3. Specهای 001 تا 026 (جدول زیر)

## فهرست Specها
| # | فایل | محدوده | وابستگی‌های کلیدی |
|---|---|---|---|
| 001 | core-foundation | ماژول، RBAC، تنظیمات، Audit، Money، Event/Outbox | — |
| 002 | catalog | محصول، Variation، دسته، برند، نظرات | 001 |
| 003 | pricing-tax | موتور قیمت، تخفیف، کوپن، مالیات | 002 |
| 004 | inventory | انبار، رزرو، Stock Movement، انبارگردانی | 002 |
| 005 | cart-checkout | سبد، Checkout، PlaceOrder | 003, 004, 008, 009 |
| 006 | orders-returns | State Machine، فاکتور، مرجوعی، ضد تقلب | 003, 004, 007 |
| 007 | payments-wallet | درگاه‌ها، کارت‌به‌کارت، BNPL، کیف پول | 006 |
| 008 | shipping | Zone، Provider، رهگیری، زمان‌بندی | 025 |
| 009 | customers | حساب، OTP، گروه، B2B، باشگاه | 025 |
| 010 | marketing-growth | کمپین، Affiliate، پاپ‌آپ، آنالیتیکس، فید | 003, 009 |
| 011 | content-forms-media | CMS، رسانه، فرم‌ها | 018 |
| 012 | pagebuilder-core | مدل سند، Registry، Block SDK، رندر | 011, 016 |
| 013 | pagebuilder-dynamic-templates | Binding، Loop، شرط‌ها، Template، Global/Component | 012 |
| 014 | pagebuilder-editor | تجربه ویرایشگر، Undo، نسخه، قفل | 012, 013 |
| 015 | pagebuilder-governance | دسترسی، امنیت محتوا، Staging، Import/Export | 012, 014 |
| 016 | theme-engine | Theme، Customizer، Tokens، فونت، Wizard | 012, 013 |
| 017 | plugin-system | Manifest، چرخه عمر، Capability، SDK | 001 |
| 018 | seo-search | SEO فنی، Redirect، جست‌وجو | 002, 011 |
| 019 | notifications | SMS/Email/پنل، الگو، OTP | 017 |
| 020 | reports-dashboard | KPI، گزارش‌ها، خروجی | 004, 006, 007 |
| 021 | api-webhooks | API v1، Sanctum، OpenAPI، Webhook | همه |
| 022 | ops-installer-updater-backup | نصب، آپدیت، Backup، Health، Queue، CI | 001 |
| 023 | security-privacy | سخت‌سازی، حریم خصوصی، Fraud، پاسخ به رخداد | همه |
| 024 | operations-support | تیکت، Task، چاپ دسته‌ای، Bulk | 006, 009, 019 |
| 025 | iran-localization | شمسی، نرمال‌سازی، استان/شهر، Neshan، مودیان، PDF | 001 |
| 026 | import-migration | CSV، مهاجرت از ووکامرس، Export | 002, 006, 009, 022 |

## نقشه فازبندی پیشنهادی (بر اساس برچسب‌ها)
- **فاز ۰ — پایه:** 001، 025 (تاریخ/نرمال‌سازی/استان)، 022 (Installer، Backup، Health)، 023 (سخت‌سازی پایه)
- **فاز ۱ — هسته فروش:** 002، 003، 004، 009، 005، 006، 007 (زرین‌پال + کارت‌به‌کارت + COD)، 008، 019 (SMS/OTP)
- **فاز ۲ — صفحه‌ساز و ظاهر:** 016، 012، 013، 014، 015، 011، 018 — چون هسته تمایز محصول است، می‌تواند موازی با فاز ۱ شروع شود
- **فاز ۳ — رشد و یکپارچگی:** 021 (API)، 020، 024، 026، 017 (Plugin کامل — هسته Registry از فاز ۰)
- **فاز ۴ — اکوسیستم:** 010، Marketplace و لایسنس (017/V2-V3)، Staging، Starter Kitها

> نکته: Registry، Hook و Contractها (درگاه، Provider، Block) باید از فاز ۰/۱ ساخته شوند تا افزونه‌ها بعداً بدون بازنویسی اضافه شوند.

## معنی برچسب‌ها
`[M]` نسخه ۱ · `[V2]` نسخه ۲ · `[V3]` بعدتر. شناسه‌ها: `FR` عملکردی، `NFR` غیرعملکردی، `BR` قانون کسب‌وکار.

## تصمیم‌های بازِ باقی‌مانده (نیازمند نظر شما)
1. **نسخه فریم‌ورک‌ها:** Laravel 13 + Filament 5 + Livewire 4 را پیش از قطعی‌شدن برای سازگاری و پایداری بررسی کنید؛ در Plan تثبیت شود.
2. **موتور PDF:** انتخاب نهایی (mPDF یا جایگزین) پس از تست Snapshot فارسی.
3. **سرور Novera Cloud (اختیاری):** دامنه واقعی لایسنس/آپدیت/Marketplace و زمان‌بندی (D-07).
4. **Staging سایت (SPEC-015):** در V2 گذاشته شده؛ اگر برای آژانس‌ها حیاتی است ارتقا به M.
5. **BNPL/سامانه مودیان:** فقط قرارداد (Contract) در V2؛ ارائه‌دهندگان واقعی بعداً.

## قدم بعدی در Spec Kit
`/speckit.constitution` ← محتوای `00-constitution.md` ·
`/speckit.specify` ← هر Spec جداگانه به ترتیب فازها ·
`/speckit.plan` ← بر اساس TAD + `01-decisions.md` ·
`/speckit.tasks` ← به ازای هر FR با برچسب [M] فاز جاری.
