# SPEC-008: Shipping
Priority: M | Depends: 001, 002, 025 | Module: `Shipping`

## 1. هدف
محاسبه و اجرای ارسال با Providerهای مستقل، رهگیری، زمان‌بندی و چاپ برچسب.

## 2. نیازمندی‌ها
**روش‌ها و نرخ‌ها**
- FR-SHP-01 [M] نرخ ثابت، ارسال رایگان (با شرط مبلغ)، بر اساس وزن، مبلغ سفارش، استان/شهر، دریافت حضوری، ارسال سفارشی.
- FR-SHP-02 [M] Zone (استان/شهر/کد پستی) و ماتریس نرخ؛ ترتیب اولویت Zone.
- FR-SHP-03 [M] محدودیت ارسال برای محصول/دسته (مثلاً فقط حضوری یا فقط شهر خاص).
- FR-SHP-04 [M] Provider مستقل با قرارداد: `calculateRates`، `createShipment`، `track`، `cancel`، `printLabel`.

**Provider و اتصال**
- FR-SHP-10 [M] کد رهگیری دستی و تاریخچه وضعیت (`shipment_events`).
- FR-SHP-11 [V2] اتصال به پست، تیپاکس، چاپار (افزونه): محاسبه نرخ از API، ثبت خودکار مرسوله، دریافت وضعیت.
- FR-SHP-12 [V2] پیک درون‌شهری (مدیریت پیک، ارجاع سفارش، وضعیت).
- FR-SHP-13 [V2] چاپ برچسب پستی و پیکینگ‌لیست (دسته‌ای).

**زمان‌بندی**
- FR-SHP-20 [V2] بازه تحویل (Time Slot) با ظرفیت و مهلت ثبت؛ تقویم کاری/تعطیلات شمسی (SPEC-025).
- FR-SHP-21 [V2] زمان تقریبی تحویل بر اساس شهر و Provider.

## 3. قوانین
- BR-SHP-01 هزینه ارسال از Pricing Engine عبور می‌کند و در Snapshot سفارش ثبت می‌شود.
- BR-SHP-02 تغییر وضعیت Shipment، `fulfillment_status` سفارش را از طریق Application Service تغییر می‌دهد.
- BR-SHP-03 اگر هیچ روش ارسال معتبر نبود، Checkout پیام و راه حل نشان می‌دهد.
- BR-SHP-04 خطای Provider خارجی نباید Checkout را قفل کند؛ نرخ پیش‌فرض/جایگزین قابل تنظیم.

## 4. داده
`shipping_methods`، `shipping_zones`، `shipping_zone_regions`، `shipping_rates`، `shipments`، `shipment_items`، `shipment_events`، `delivery_slots`، `couriers`.

## 5. Event
`shipment.created`، `shipment.status_changed`، `shipment.delivered`.

## 6. معیار پذیرش
- سبد با وزن ۳ کیلو به تهران → نرخ صحیح از Zone درست.
- ارسال جزئی دو Shipment با دو رهگیری می‌سازد.
- افزونه Provider جدید بدون تغییر Core اضافه می‌شود.
