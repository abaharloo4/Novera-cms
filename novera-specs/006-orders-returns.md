# SPEC-006: Orders, Invoices & Returns
Priority: M | Depends: 002, 003, 004, 007, 008, 009 | Modules: `Orders`, `Returns`

## 1. هدف
چرخه کامل سفارش با State Machine رسمی، فاکتور، ارسال جزئی، مرجوعی و Audit کامل.

## 2. نیازمندی‌ها
**State Machine (سه محور مستقل)**
- FR-ORD-01 [M] `order_status`: pending_payment، processing، on_hold، ready_to_ship، shipped، completed، cancelled، refunded، partially_refunded.
- FR-ORD-02 [M] `payment_status`: unpaid، pending_verification، paid، failed، partially_paid، refunded، partially_refunded.
- FR-ORD-03 [M] `fulfillment_status`: unfulfilled، partially_fulfilled، fulfilled، returned.
- FR-ORD-04 [M] جدول Transition مجاز در کد؛ هر تغییر با کاربر/سیستم، زمان، مقدار قبل/بعد در `order_status_history`.
- FR-ORD-05 [V2] **وضعیت سفارشی** با رنگ، پیامک/ایمیل خودکار و قانون اتوماسیون.

**ثبت و مدیریت**
- FR-ORD-10 [M] ایجاد سفارش با Snapshot کامل (SPEC-003).
- FR-ORD-11 [M] سفارش دستی (مشتری موجود/جدید، افزودن محصول، تخفیف، هزینه اضافی، پرداخت دستی).
- FR-ORD-12 [M] ویرایش مجاز: آدرس، یادداشت، افزودن/حذف ردیف قبل از ارسال با **بازمحاسبه** و ثبت مابه‌التفاوت (پرداخت اضافه/بازپرداخت).
- FR-ORD-13 [M] یادداشت داخلی/مشتری، تاریخچه، لغو (با آزادسازی رزرو و بازپرداخت).
- FR-ORD-14 [M] لغو خودکار سفارش پرداخت‌نشده پس از مهلت قابل تنظیم.
- FR-ORD-15 [V2] برچسب سفارش، ارجاع به کارمند، سفارش مجدد (Reorder) برای مشتری.
- FR-ORD-16 [V2] **Quote/پیش‌فاکتور** B2B و تبدیل به سفارش.

**ارسال و تکمیل**
- FR-ORD-20 [M] ثبت شماره رهگیری و Shipment؛ [M] **ارسال جزئی** (تقسیم سفارش به چند Shipment).
- FR-ORD-21 [M] تکمیل خودکار پس از تحویل/مهلت.

**بازپرداخت**
- FR-ORD-30 [M] بازپرداخت کامل/جزئی (به درگاه در صورت پشتیبانی، به کیف پول، یا دستی) با ثبت در `order_refunds`.
- FR-ORD-31 [M] بازپرداخت ردیف‌به‌ردیف با گزینه بازگرداندن به انبار.

**فاکتور**
- FR-ORD-40 [M] فاکتور PDF فارسی/RTL؛ قالب قابل ویرایش (SPEC-012).
- FR-ORD-41 [M] **شماره‌گذاری پیوسته بدون شکاف** با Sequence قفل‌شده (D-20).
- FR-ORD-42 [V2] ارسال به سامانه مودیان از طریق `TaxAuthorityProvider` (SPEC-025).
- FR-ORD-43 [M] چاپ دسته‌ای فاکتور/برچسب/پیکینگ‌لیست (SPEC-024).

**مرجوعی (RMA)**
- FR-ORD-50 [V2] درخواست مرجوعی مشتری (ردیف، دلیل، تصویر) ← تأیید/رد ← دریافت ← بازگشت وجه/تعویض/اعتبار ← Restock/معیوب.
- FR-ORD-51 [V2] سیاست مرجوعی قابل تنظیم (مهلت، دسته‌های مستثنی).

**ضد تقلب**
- FR-ORD-60 [M] لیست سیاه (موبایل، IP، آدرس) و محدودیت COD برای مشتری جدید.
- FR-ORD-61 [V2] امتیاز ریسک سفارش و قرار دادن خودکار در On Hold.

## 3. قوانین
- BR-ORD-01 Transition نامعتبر (مثلاً completed → pending_payment) رد می‌شود.
- BR-ORD-02 سفارش پرداخت‌شده حذف نمی‌شود؛ فقط لغو/بازپرداخت.
- BR-ORD-03 هر تغییر مالی سفارش Audit و Event دارد.
- BR-ORD-04 بازپرداخت از مبلغ پرداخت‌شده بیشتر نمی‌شود.
- BR-ORD-05 حذف محصول/مشتری روی سفارش‌ها بی‌اثر است.

## 4. داده
`orders`، `order_items`، `order_addresses`، `order_totals`، `order_status_history`، `order_notes`، `order_refunds`، `order_refund_items`، `shipments`(SPEC-008)، `invoices`، `invoice_sequences`، `order_tags`، `return_requests`، `return_items`، `quotes`، `blacklist_entries`.

## 5. Event/Hook
`order.created`، `order.paid`، `order.status_changed`، `order.cancelled`، `order.refunded`، `order.shipped`، `order.completed`، `return.requested`.

## 6. معیار پذیرش
- هر Transition غیرمجاز در تست Matrix رد می‌شود.
- ویرایش ردیف سفارش پرداخت‌شده، مابه‌التفاوت و تراکنش جبرانی می‌سازد.
- شماره فاکتور در ۵۰ ایجاد هم‌زمان بدون شکاف و تکرار است.
- بازپرداخت جزئی دو بار پشت‌سرهم از مجموع پرداخت بیشتر نمی‌شود.
