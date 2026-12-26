# SPEC-019: Notifications & OTP
Priority: M | Depends: 001, 009, 017 | Module: `Notifications`

## 1. هدف
اعلان چندکاناله مبتنی بر رویداد، با قالب قابل ویرایش (Builder)، صف و لاگ تحویل، و سرویس OTP امن.

## 2. نیازمندی‌ها
**کانال‌ها و رویدادها**
- FR-NTF-01 [M] کانال‌ها: SMS، Email، اعلان داخل پنل، Webhook (SPEC-021)؛ [V3] تلگرام، بله، ایتا، واتساپ، Web Push (افزونه).
- FR-NTF-02 [M] رویدادها: ثبت سفارش، پرداخت موفق/ناموفق، تغییر وضعیت، آماده‌سازی، ارسال، تکمیل، لغو، مرجوعی، ثبت‌نام، موجود شدن، سبد رهاشده، تیکت، موجودی کم (مدیر).
- FR-NTF-03 [M] ماتریس «رویداد × کانال × گیرنده (مشتری/مدیر/نقش)» قابل پیکربندی.

**قالب**
- FR-NTF-10 [M] قالب هر رویداد/کانال/زبان قابل ویرایش با متغیرها (`{order.number}`، `{customer.name}`، `{tracking_code}`) و Preview با داده نمونه.
- FR-NTF-11 [M] قالب ایمیل با Page Builder (SPEC-012، نوع `email`)؛ SMS متنی با شمارنده نویسه/بخش (Unicode).
- FR-NTF-12 [M] **قالب «الگودار» (Pattern/Template ID)** برای Providerهای ایرانی که فقط پیامک تأییدشده می‌پذیرند؛ نگاشت متغیرها به پارامتر Provider.
- FR-NTF-13 [M] Fallback به متن معمولی اگر Provider الگو را پشتیبانی نکند.

**Providerها**
- FR-NTF-20 [M] قرارداد `SmsProvider`: `send`، `sendPattern`، `status`، `balance`، `capabilities`؛ افزونه‌های رسمی: ملی‌پیامک، کاوه‌نگار، فرازاس‌ام‌اس.
- FR-NTF-21 [M] Fallback بین Providerهای اصلی/پشتیبان و ثبت هزینه/اعتبار.
- FR-NTF-22 [M] قرارداد `EmailProvider` (SMTP، API).

**ارسال و لاگ**
- FR-NTF-30 [M] همه ارسال‌ها از Queue/Outbox با Retry نمایی، Dead-letter و Idempotency.
- FR-NTF-31 [M] لاگ: گیرنده (ماسک)، قالب، وضعیت، پاسخ Provider، هزینه، زمان؛ Callback وضعیت تحویل.
- FR-NTF-32 [M] اولویت (OTP > تراکنشی > تبلیغاتی)، ساعات مجاز برای پیام تبلیغاتی، محدودیت نرخ.
- FR-NTF-33 [M] اعلان داخل پنل: لیست، خوانده‌نشده، لینک عملیاتی. [V2] زنده (SSE/WebSocket).

**OTP**
- FR-OTP-01 [M] کد ۴–۶ رقمی، Hash در دیتابیس، انقضا، محدودیت تلاش، Cooldown ارسال مجدد، Rate Limit موبایل/IP/دستگاه.
- FR-OTP-02 [M] Provider مستقل؛ [V3] Fallback تماس صوتی.
- FR-OTP-03 [M] Captcha پس از رفتار مشکوک، لیست سیاه، سقف روزانه (ضد SMS Pumping).

## 3. قوانین
- BR-NTF-01 اعلان هرگز فرآیند اصلی را مسدود نمی‌کند (Async).
- BR-NTF-02 پیام تبلیغاتی فقط با رضایت.
- BR-NTF-03 داده حساس (OTP، لینک بازیابی) در لاگ ماسک می‌شود.
- BR-NTF-04 Retry فقط برای خطای موقت؛ شماره نامعتبر Retry نمی‌شود.

## 4. داده
`notification_templates`، `notification_template_translations`، `notification_rules`، `notification_logs`، `notification_providers`، `panel_notifications`، `otp_codes`.

## 5. معیار پذیرش
- پرداخت موفق → یک پیامک مشتری + یک اعلان مدیر، بدون تکرار با Retry.
- Provider اصلی Down → ارسال از پشتیبان و ثبت در لاگ.
- OTP پس از ۵ تلاش اشتباه قفل؛ ارسال بیش از سقف Rate-limit.
- ویرایش قالب پیامک در پنل بدون دیپلوی اعمال می‌شود.
