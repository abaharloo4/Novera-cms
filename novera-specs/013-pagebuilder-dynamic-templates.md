# SPEC-013: Page Builder — Dynamic Content, Templates & Reusability
Priority: M | Depends: 012, 002, 009 | Module: `PageBuilder`

## 1. هدف
اتصال ظاهر به داده (محصول، دسته، مشتری، تنظیمات) و ساخت Templateهای قابل اعمال شرطی؛ استفاده مجدد با Global Section و Component.

## 2. Data Binding
- FR-PBD-01 [M] هر Setting قابل‌اتصال می‌تواند به‌جای مقدار ثابت `{"$bind": "<path>"}` باشد (متن، تصویر، لینک، رنگ، عدد، لیست).
- FR-PBD-02 [M] **Context Stack**: سند در Context اجرا می‌شود (`product`، `category`، `brand`، `post`، `customer`، `cart`، `order`، `store`، `request`). Loop Context جدید می‌سازد (`item`).
- FR-PBD-03 [M] فقط مسیرهای ثبت‌شده در **Data Source Registry** مجازند (ماژول‌ها فیلدهای امن عمومی را ثبت می‌کنند)؛ دسترسی مستقیم به Model یا Query دلخواه ممنوع.
- FR-PBD-04 [M] **Fallback** و فرمت‌دهی: مقدار پیش‌فرض، پیشوند/پسوند، فرمت پول/عدد/تاریخ (شمسی)، برش متن.
- FR-PBD-05 [M] **Dynamic Tags**: تاریخ شمسی، نام مشتری، تعداد موجودی، درصد تخفیف، تعداد باقی‌مانده تا پایان فروش، مبلغ باقی‌مانده تا ارسال رایگان.
- FR-PBD-06 [V2] بایندینگ به Custom Fields تعریف‌شده توسط کاربر روی محصول/دسته/صفحه.

## 3. Query / Loop
- FR-PBD-10 [M] Block `query.loop` با منبع: محصولات، دسته‌ها، برندها، مقالات، سفارش‌های مشتری، نظرات.
- FR-PBD-11 [M] فیلتر (دسته، برند، برچسب، ویژگی، تخفیف‌دار، پرفروش، جدید، در موجودی، محدوده قیمت)، مرتب‌سازی، تعداد، Offset، **صفحه‌بندی/Load More/Infinite**.
- FR-PBD-12 [M] Query از **Context** ارث می‌برد (مثلاً «محصولات همین دسته»، «مشابه»، «مرتبط»).
- FR-PBD-13 [M] حالت خالی (Empty State) و Skeleton.
- FR-PBD-14 [M] Template آیتم: هر آیتم Loop با Blockهای دلخواه (Card Template).
- FR-PBD-15 [M] سقف اجرایی: حداکثر ۴۸ آیتم در هر Query و ۱۰ Query پویا در هر صفحه (قابل تنظیم)؛ Query بهینه (Eager Loading، Index).

## 4. Display Conditions
- FR-PBD-20 [M] هر Node می‌تواند `conditions` داشته باشد: گروه‌های AND/OR تو در تو.
- FR-PBD-21 [M] انواع شرط: دستگاه، ورود/عدم ورود، نقش/گروه مشتری، تاریخ/ساعت/روز هفته (شمسی)، شهر/استان (از آدرس)، محتوای سبد (محصول/دسته/مبلغ)، وضعیت موجودی، تخفیف فعال، زبان، منبع ترافیک (UTM)، اولین بازدید، مقدار Binding.
- FR-PBD-22 [M] شروع/پایان نمایش زمان‌دار برای هر Node.
- FR-PBD-23 [M] شرط‌های وابسته به کاربر/سبد نتیجه را Cache سراسری نمی‌کنند (Vary Key یا رندر پویا).
- FR-PBD-24 [M] ارزیابی شرط سمت سرور (بدون افشای محتوای مخفی در HTML)؛ شروط صرفاً دستگاهی (CSS) مجاز.

## 5. Template Builder
- FR-PBD-30 [M] Template برای: محصول، دسته، برند، مقاله، جست‌وجو، سبد، Checkout، حساب (هر زیرصفحه)، ۴۰۴، بایگانی.
- FR-PBD-31 [M] **قانون اعمال** (Assignment): شرط بر اساس نوع محصول، دسته، برند، برچسب، ویژگی، قیمت، موجودی، شناسه خاص؛ **اولویت** و Fallback به Template پیش‌فرض Theme.
- FR-PBD-32 [M] Template پیش‌فرض Theme قابل Override کامل (D-02).
- FR-PBD-33 [M] پیش‌نمایش با **انتخاب نمونه داده** (یک محصول واقعی) و حالت «بدون داده» برای تست Empty/Fallback.
- FR-PBD-34 [M] تشخیص تعارض (دو Template با اولویت برابر) و هشدار.

## 6. Global Sections و Components
- FR-PBD-40 [M] **Global Sections**: Header، Footer، Mega Menu، Announcement؛ یکبار ساخته و در همه صفحات استفاده؛ Override در سطح صفحه/Template (جایگزینی یا غیرفعال‌سازی).
- FR-PBD-41 [M] **Component قابل استفاده مجدد**: ساخت از Section/Block؛ تغییر در Component در همه جا اعمال می‌شود؛ **Override** ثابت‌شده روی تنظیمات مشخص (Slot/Property).
- FR-PBD-42 [V2] **Variant** برای Component (مثلاً دکمه اصلی/ثانویه/خطر).
- FR-PBD-43 [M] **Detach** (جدا کردن Instance از Component).
- FR-PBD-44 [M] شمارش مصرف Component و هشدار قبل از حذف.

## 7. بلوک‌های فروشگاهی پویا
`product.title`، `product.price` (با تخفیف و Strike)، `product.gallery`، `product.variation_selector`، `product.add_to_cart`، `product.stock`، `product.badges`، `product.attributes`، `product.reviews`، `product.related`، `product.countdown`، `cart.items`، `cart.totals`، `cart.coupon`، `checkout.form`، `account.orders`، `search.results`، `filters.facets`، `breadcrumb`.
- FR-PBD-50 [M] این Blockها **فقط در Context معتبر** قابل افزودن‌اند (مثلاً `product.price` فقط در Template محصول یا داخل Loop محصول).
- FR-PBD-51 [M] رفتار تعاملی (انتخاب Variation، افزودن به سبد) از API/Livewire مجاز؛ بدون اجرای کد کاربر.

## 8. Cache
- BR-PBD-01 بخش ایستای صفحه کامل Cache می‌شود؛ بخش پویا Fragment Cache با کلید (Block، Context، Vary: زبان/گروه/ارز).
- BR-PBD-02 تغییر محصول، قیمت یا موجودی Fragmentهای وابسته را Invalidate می‌کند (Tag-based، با Fallback بر TTL کوتاه در Driverهای فاقد Tag).
- BR-PBD-03 کش منبع حقیقت قیمت/موجودی نیست؛ قیمت و موجودی در Add-to-cart همیشه از سرور تأیید می‌شود.

## 9. معیار پذیرش
- Template «محصولات دسته لپ‌تاپ» فقط روی آن دسته اعمال می‌شود و بقیه Template عمومی می‌گیرند.
- Block قیمت خارج از Context محصول به‌عنوان خطا در Editor نشان داده می‌شود و Publish را رد می‌کند.
- شرط «مشتری گروه VIP» محتوای VIP را به غیر VIP در HTML ارسال نمی‌کند.
- Component هدر با ۲۰ استفاده، با یک تغییر در همه صفحات به‌روز می‌شود.
