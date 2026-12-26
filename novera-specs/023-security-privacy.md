# SPEC-023: Security, Privacy & Fraud Prevention
Priority: M | Depends: 001, 009, 015, 017 | Module: `Security` (Cross-cutting)

## 1. هدف
الزامات امنیتی متمرکز که در سایر Specها ارجاع داده شده‌اند: سخت‌سازی، حفاظت داده، حریم خصوصی، ضد تقلب و پاسخ به رخداد.

## 2. سخت‌سازی برنامه
- FR-SEC-01 [M] CSRF برای همه فرم‌ها، SameSite Cookie، Session امن (HttpOnly/Secure)، چرخش Session پس از ورود.
- FR-SEC-02 [M] هدرهای امنیتی: CSP (جدا برای پنل، Storefront و Builder)، HSTS، X-Content-Type-Options، Referrer-Policy، Permissions-Policy، Frame-Ancestors.
- FR-SEC-03 [M] Rate Limiting لایه‌ای (ورود، OTP، جست‌وجو، API، کوپن، Checkout) با کلید ترکیبی IP+حساب+دستگاه.
- FR-SEC-04 [M] آپلود امن: بررسی MIME واقعی، پسوند Allowlist، تغییر نام، ذخیره خارج از Web Root برای فایل خصوصی، اسکن اختیاری (ClamAV Provider [V2]).
- FR-SEC-05 [M] جلوگیری از SSRF در همه درخواست‌های خروجی (Webhook، Import از URL، Embed Fetch): Block شبکه خصوصی/Loopback/Metadata، محدودیت Redirect.
- FR-SEC-06 [M] محافظت Mass Assignment، SQL Injection (Binding)، Open Redirect (Allowlist `return_url`)، Path Traversal.
- FR-SEC-07 [M] Captcha قابل جایگزینی (Provider: Turnstile، hCaptcha، سرویس ایرانی) در ورود/OTP/فرم‌ها.

## 3. احراز هویت و نشست
- FR-SEC-10 [M] سیاست رمز عبور (طول، فهرست رمزهای لو‌رفته اختیاری)، قفل موقت پس از تلاش ناموفق.
- FR-SEC-11 [M] TOTP مدیران، Recovery Codes، امکان الزام برای نقش‌ها (SPEC-001).
- FR-SEC-12 [M] Sessionهای فعال، خروج از همه، اعلان ورود از دستگاه جدید.
- FR-SEC-13 [V2] محدودیت IP/ساعت، Passkey.
- FR-SEC-14 [M] مسیر پنل قابل تغییر (`/admin` سفارشی) و ثبت تلاش‌های ورود.

## 4. حفاظت داده
- FR-SEC-20 [M] رمزنگاری Secretها و کلیدهای درگاه (Encrypted Casts با APP_KEY)؛ چرخش کلید با Re-encrypt Command.
- FR-SEC-21 [M] ماسک داده حساس در لاگ/Audit/API (موبایل، کارت، توکن).
- FR-SEC-22 [M] ذخیره نکردن اطلاعات کارت؛ فقط ۴ رقم آخر در صورت نیاز.
- FR-SEC-23 [M] Backup رمزنگاری‌شده و محافظت دسترسی (SPEC-022).
- FR-SEC-24 [M] Soft Delete + Retention برای داده شخصی؛ ناشناس‌سازی (SPEC-009).

## 5. ضد تقلب (Fraud)
- FR-SEC-30 [M] لیست سیاه (موبایل، IP، آدرس، شماره کارت هش‌شده) و محدودیت COD مشتری جدید (SPEC-006).
- FR-SEC-31 [M] محدودیت ساخت سفارش/پرداخت ناموفق پشت‌سرهم از یک IP/موبایل.
- FR-SEC-32 [V2] **امتیاز ریسک سفارش**: قوانین قابل تنظیم (سفارش اول، مبلغ بالا، IP/شهر ناهمخوان، تعداد بالا، کارت‌به‌کارت مکرر) ← On Hold + اعلان.
- FR-SEC-33 [M] ضد سوءاستفاده کوپن (ثبت‌نام انبوه، چند حساب با یک موبایل/دستگاه).
- FR-SEC-34 [M] ضد SMS Pumping (سقف روزانه، Captcha تطبیقی) — SPEC-019.

## 6. افزونه و زنجیره تأمین
- FR-SEC-40 [M] امضا و Hash بسته (SPEC-017/022)؛ `composer audit` و بررسی آسیب‌پذیری وابستگی‌ها در CI.
- FR-SEC-41 [M] فرایند انتشار وصله امنیتی (Security Release) و اعلان در پنل.
- FR-SEC-42 [M] سیاست افشای مسئولانه (`security.txt`، SECURITY.md).

## 7. حریم خصوصی و انطباق
- FR-SEC-50 [M] ثبت رضایت‌نامه (ثبت‌نام، پیامک/ایمیل تبلیغاتی، کوکی)، بنر رضایت کوکی قابل تنظیم.
- FR-SEC-51 [M] خروجی و حذف/ناشناس‌سازی داده مشتری (SPEC-009).
- FR-SEC-52 [M] صفحات قانونی (حریم خصوصی، قوانین، مرجوعی) به‌صورت Template آماده و قابل ویرایش.
- FR-SEC-53 [M] لاگ دسترسی به داده حساس مشتری توسط کارکنان (Audit).

## 8. پاسخ به رخداد
- FR-SEC-60 [M] «حالت اضطراری»: غیرفعال‌سازی یک‌کلیکی پرداخت‌ها/افزونه‌ها/API/ثبت‌نام و ابطال همه Tokenها و Sessionها.
- FR-SEC-61 [M] اعلان رخدادهای امنیتی به Super Admin (ورود مشکوک، تغییر Permission، تغییر تنظیمات درگاه).
- FR-SEC-62 [M] گزارش «سلامت امنیتی» در پنل (APP_DEBUG روشن، HTTPS، Installer باز، Permission پوشه‌ها، نسخه PHP، Document Root).

## 9. قوانین
- BR-SEC-01 هر Endpoint جدید باید Permission و Rate Limit مشخص داشته باشد (Architecture Test).
- BR-SEC-02 Secret هرگز در Repository، لاگ، Response یا Export ظاهر نمی‌شود.
- BR-SEC-03 تغییر تنظیمات درگاه/ورود/نقش نیازمند تأیید مجدد رمز (Sudo Mode).

## 10. داده
`security_events`، `blacklist_entries`، `risk_rules`، `risk_assessments`، `consents`، `login_attempts`، `two_factor_secrets`، `recovery_codes`.

## 11. معیار پذیرش
- تست XSS/CSRF/SSRF/Open Redirect/Upload خودکار در CI سبز است.
- Sudo Mode برای تغییر کلید درگاه الزام می‌شود.
- «حالت اضطراری» همه Tokenها را ابطال و پرداخت را غیرفعال می‌کند.
- سفارش COD مشتری جدید بالاتر از سقف به On Hold می‌رود.
