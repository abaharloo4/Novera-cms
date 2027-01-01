# SPEC-001: Core Foundation
Priority: M | Depends: — | Module: `Core`

## 1. هدف
زیرساخت مشترک: ثبت ماژول‌ها، دسترسی، تنظیمات، ترجمه، Money، Audit، Event/Hook و رویدادهای سیستمی.

## 2. بازیگران
Super Admin، مدیران با نقش‌های مختلف، توسعه‌دهنده ماژول/افزونه، سیستم (Job/Scheduler).

## 3. نیازمندی‌های عملکردی
**Module Manager**
- FR-COR-01 [M] هر ماژول Manifest دارد: ID، نام، نسخه، وابستگی، حداقل نسخه Core، ServiceProvider، Routes، Migrations، Permissions، Events، منوی ادمین، Settings.
- FR-COR-02 [M] Module Registry وابستگی‌ها را اعتبارسنجی و چرخه را رد می‌کند.
- FR-COR-03 [M] ماژول‌های Core غیرقابل غیرفعال‌سازی‌اند؛ ماژول‌های اختیاری (Reviews، Returns، ...) قابل فعال/غیرفعال‌اند.

**RBAC**
- FR-COR-10 [M] نقش‌های پیش‌فرض: Super Admin، Store Manager، Product Manager، Order Manager، Inventory Manager، Accountant، Content Manager، Marketing Manager، Support Agent، Customer.
- FR-COR-11 [M] نقش قابل ساخت/ویرایش/حذف؛ نقش پیش‌فرض Super Admin غیرقابل حذف.
- FR-COR-12 [M] نام Permission: `module.resource.action`. کنترل در سطح ماژول، عملیات و Policy.
- FR-COR-13 [M] کنترل رکوردی (مثلاً سفارش‌های منتسب به خود) و **کنترل فیلدی** (مخفی‌سازی قیمت تمام‌شده/اطلاعات مالی).
- FR-COR-14 [M] هر کاربر چند نقش دارد؛ مجموع Permissionها اعمال می‌شود؛ Deny صریح ندارد (ساده)، مگر Policy رکوردی.
- FR-COR-15 [V2] محدودیت IP/ساعت برای نقش‌های حساس.

**Settings**
- FR-COR-20 [M] Settings تایپ‌دار، Scope‌دار (global/module/plugin/theme)، با Schema و اعتبارسنجی؛ UI خودکار از Schema.
- FR-COR-21 [M] Secretها رمزنگاری‌شده و در UI ماسک.
- FR-COR-22 [V2] Export/Import تنظیمات.

**Audit و لاگ**
- FR-COR-30 [M] Audit Log: کاربر، زمان، IP، موجودیت، مقدار قبلی/جدید. غیرقابل ویرایش.
- FR-COR-31 [M] System Log جدا از Audit؛ سطح‌بندی؛ قابل مشاهده در پنل.

**Localization**
- FR-COR-40 [M] fa/en؛ فایل ترجمه + جدول ترجمه برای داده‌های دامنه.
- FR-COR-41 [M] Fallback زبان و مقدار پیش‌فرض؛ کلید ترجمه‌نشده در Log ثبت می‌شود.

**Money و Currency**
- FR-COR-50 [M] `Money` Value Object (Amount BIGINT ریال، Currency، Precision، Format). عملیات: جمع، تفریق، ضرب در ضریب با Rounding Policy، تقسیم با توزیع باقی‌مانده.
- FR-COR-51 [M] نمایش ریال/تومان و ارقام فارسی/انگلیسی در لایه Presentation.
- FR-COR-52 [V2] نرخ تبدیل ارز و چندارزی.

**Event, Hook, Outbox**
- FR-COR-60 [M] Domain Event بر پایه Laravel Event؛ Hook (Action/Filter) با قرارداد، Payload ثابت و مدیریت خطا.
- FR-COR-61 [M] Outbox Pattern برای پردازش خارجی/تکرارپذیر (Webhook، پیامک، ایمیل).
- FR-COR-62 [M] Idempotency Key Store (جدول + TTL).

**احراز هویت مدیران**
- FR-COR-70 [M] رمز عبور Hash، محدودیت تلاش ورود، Session امن، ورود دومرحله‌ای TOTP برای مدیران (اختیاری، قابل اجبار برای نقش).
- FR-COR-71 [M] لاگ ورود و Sessionهای فعال با امکان خروج از همه.

**سایر**
- FR-COR-80 [M] اعلان داخل پنل (Polling)؛ [V2] زنده (WebSocket/SSE).
- FR-COR-81 [M] Maintenance Mode با صفحه قابل ویرایش.
- FR-COR-82 [M] Health Check: دیتابیس، Queue، Scheduler، Storage، دیسک.

## 4. قوانین و حالت‌های خاص
- BR-COR-01 حذف نقش در حال استفاده ممکن نیست مگر انتقال کاربران.
- BR-COR-02 Permission جدید ماژول/افزونه هنگام فعال‌سازی ثبت و به Super Admin داده می‌شود.
- BR-COR-03 Audit برای تغییر نقش، Permission، تنظیمات مالی، قیمت و موجودی اجباری است.

## 5. داده (جداول کلیدی)
`users`، `roles`، `permissions`، `role_permissions`، `user_roles`، `settings`، `modules`، `audit_logs`، `system_logs`، `idempotency_keys`، `outbox_messages`، `translations`، `user_sessions_log`.

## 6. Eventها
`user.logged_in`، `user.role_changed`، `settings.updated`، `module.activated`.

## 7. معیار پذیرش
- ماژول با وابستگی چرخه‌ای ثبت نمی‌شود (تست).
- دسترسی فیلدی مالی برای نقش بدون مجوز نمایش داده نمی‌شود (تست Feature).
- Money هیچ‌گاه Float تولید نمی‌کند (تست Property + Architecture).
- Audit رکورد تغییرات را با مقدار قبل/بعد ثبت می‌کند.

## 8. خارج از محدوده
Multi-store/Multi-tenant (D-15).
