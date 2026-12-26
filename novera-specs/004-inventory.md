# SPEC-004: Inventory
Priority: M | Depends: 001, 002 | Module: `Inventory`

## 1. هدف
موجودی قابل اعتماد، بدون فروش بیش از حد در هم‌زمانی، با ثبت کامل تاریخچه.

## 2. نیازمندی‌ها
**هسته**
- FR-INV-01 [M] یک یا چند انبار؛ موجودی هر محصول/Variation به‌ازای انبار.
- FR-INV-02 [M] تمام تغییرات فقط با **Stock Movement** (ورود، خروج، انتقال، اصلاح، رزرو، آزادسازی، مرجوعی، معیوب) با دلیل و کاربر.
- FR-INV-03 [M] موجودی نامحدود و «عدم مدیریت موجودی» به‌ازای محصول.
- FR-INV-04 [M] مدیریت موجودی Variation.

**رزرو**
- FR-INV-10 [M] رزرو Atomic هنگام ثبت سفارش (قفل ردیف یا Update شرطی)؛ شناسه سفارش، زمان انقضا.
- FR-INV-11 [M] آزادسازی خودکار با لغو سفارش/انقضای پرداخت (Job زمان‌بندی‌شده).
- FR-INV-12 [M] موجودی قابل‌فروش = فیزیکی − رزرو.

**عملیات**
- FR-INV-20 [M] انتقال بین انبارها (درخواست، ارسال، دریافت).
- FR-INV-21 [M] اصلاح موجودی با دلیل اجباری.
- FR-INV-22 [M] هشدار موجودی کم (آستانه به‌ازای محصول/سراسری).
- FR-INV-23 [M] کالای معیوب و مرجوعی (بازگشت به انبار یا قرنطینه).
- FR-INV-24 [M] **Backorder** با سقف و پیام.
- FR-INV-25 [M] **انبارگردانی** (Stocktake): شمارش، اختلاف، تأیید و اصلاح خودکار.
- FR-INV-26 [M] اشتراک «موجود شد خبرم کن» و ارسال اعلان.

**پیشرفته**
- FR-INV-30 [V2] شماره بچ/سریال.
- FR-INV-31 [V2] تأمین‌کننده، سفارش خرید، قیمت تمام‌شده (Landed Cost).
- FR-INV-32 [V3] اسکن بارکد، تاریخ انقضا، پیش‌بینی موجودی.

## 3. قوانین هم‌زمانی
- BR-INV-01 رزرو: `UPDATE ... SET reserved = reserved + :q WHERE available >= :q` یا `SELECT ... FOR UPDATE` در Transaction؛ هر دو روی MySQL/PostgreSQL تست می‌شوند.
- BR-INV-02 Movement Append-only؛ اصلاح با Movement جبرانی.
- BR-INV-03 مانده Cache شده فقط برای نمایش؛ مرجع جمع Movementها/ردیف موجودی.
- BR-INV-04 Deadlock با Retry محدود (۳ بار) مدیریت می‌شود.

## 4. داده
`warehouses`، `stock_items`، `stock_movements`، `stock_reservations`، `stock_transfers`، `stock_transfer_items`، `stocktakes`، `stocktake_items`، `back_in_stock_subscriptions`، (V2) `suppliers`، `purchase_orders`، `stock_batches`.

## 5. Event
`inventory.changed`، `inventory.low`، `inventory.reserved`، `inventory.released`.

## 6. معیار پذیرش
- ۱۰۰ سفارش هم‌زمان برای موجودی ۵ → فقط ۵ موفق (تست هم‌زمانی روی هر دو DB).
- ویرایش مستقیم ستون موجودی بدون Movement غیرممکن است (Architecture Test).
- لغو سفارش رزرو را آزاد می‌کند؛ انقضای رزرو بدون سفارش پرداخت‌شده خودکار آزاد می‌شود.
