# SPEC-014: Page Builder — Editor Experience
Priority: M/V2 | Depends: 012, 013 | Module: `PageBuilder` (Presentation)

## 1. هدف
تجربه ویرایش بصری سریع، امن و RTL-aware که یک مدیر غیرفنی بتواند کل فروشگاه را با آن طراحی کند.

## 2. معماری
- FR-PBE-01 [M] اپ TypeScript مستقل (Vite) میزبانی‌شده در صفحه Blade؛ **Canvas در iframe** (ایزولاسیون CSS/JS از پنل) با Bridge پیام (D-17).
- FR-PBE-02 [M] Inspector و Layers در پنل کناری؛ Block Library قابل جست‌وجو با دسته‌بندی و علاقه‌مندی‌ها.
- FR-PBE-03 [M] ارتباط با سرور از طریق API داخلی (Application Service) برای ذخیره، Publish، پیش‌نمایش داده و بارگذاری Blockها.
- FR-PBE-04 [M] Canvas از همان Renderer واقعی (Preview Render API) برای Block استفاده می‌کند تا «آنچه می‌بینی همان است که منتشر می‌شود».

## 3. ویرایش
- FR-PBE-10 [M] **Drag & Drop** افزودن/جابه‌جایی با نشانگر محل و محدودیت قوانین (Block مجاز در Parent).
- FR-PBE-11 [M] **ویرایش درجا (Inline)** متن، عنوان، دکمه با ابزار قالب‌بندی فارسی.
- FR-PBE-12 [M] **درخت لایه‌ها (Layers)**: انتخاب، تغییر ترتیب، نام‌گذاری، قفل، پنهان‌سازی، جست‌وجو؛ Virtualized برای اسناد بزرگ.
- FR-PBE-13 [M] چندانتخابی، کپی/جای‌گذاری (بین صفحات)، **کپی/جای‌گذاری استایل**، Duplicate، گروه‌بندی.
- FR-PBE-14 [M] **Undo/Redo** با Command Pattern (Patch معکوس، نه Snapshot کل)، حداقل ۱۰۰ قدم.
- FR-PBE-15 [M] **Command Palette** (جست‌وجوی دستور/Block/صفحه) و میانبرهای کیبورد (قابل شخصی‌سازی).
- FR-PBE-16 [M] Responsive: سوئیچ Desktop/Tablet/Mobile + عرض سفارشی؛ نمایش Overrideهای هر Breakpoint؛ مخفی/نمایش در دستگاه‌ها.
- FR-PBE-17 [M] **RTL-aware**: جهت صفحه از Locale؛ ابزارها با Logical Properties (Start/End)؛ پیش‌نمایش LTR برای زبان en.
- FR-PBE-18 [M] انتخاب رسانه از کتابخانه، آپلود درجا، Alt Text اجباری-هشداردهنده.
- FR-PBE-19 [M] **پنل سبک سراسری**: Design Tokens (رنگ، فونت، فاصله، گردی، سایه)، پالت‌ها، حالت تاریک، کتابخانه فونت (SPEC-016).
- FR-PBE-20 [M] **Style Preset**: ذخیره و اعمال استایل به چند Block.

## 4. نسخه، انتشار، همکاری
- FR-PBE-30 [M] **Autosave** پیش‌نویس (Debounce) و Draft جدا از منتشرشده؛ بازیابی بعد از قطع اتصال/بستن مرورگر.
- FR-PBE-31 [M] **Revision**: لیست نسخه‌ها، پیش‌نمایش، مقایسه (Diff ساده)، بازگردانی، برچسب‌گذاری نسخه.
- FR-PBE-32 [M] **قفل ویرایش همزمان** (Heartbeat): نمایش «در حال ویرایش توسط…» و Take-over با تأیید.
- FR-PBE-33 [M] لینک **پیش‌نمایش خصوصی** (توکن، انقضا) برای ذی‌نفعان.
- FR-PBE-34 [M] **انتشار زمان‌بندی‌شده** و لغو انتشار (Unpublish) و بازگشت به نسخه قبل.
- FR-PBE-35 [V2] **A/B Test** با Variant صفحه (SPEC-010).
- FR-PBE-36 [V2] نظرات روی Block (Comment/Mention) و وضعیت بازبینی.
- FR-PBE-37 [V2] ویرایش همزمان چندنفره (CRDT/OT) — فعلاً فقط قفل.

## 5. حالت‌های ساده/پیشرفته
- FR-PBE-40 [M] **حالت ساده**: فقط Blockهای مجاز، متن و تصویر، تنظیمات پایه، پیام‌های راهنما.
- FR-PBE-41 [M] **حالت پیشرفته**: همه تنظیمات، Custom CSS (Permission)، Binding و Conditions، Layers کامل.
- FR-PBE-42 [M] قالب‌های شروع و **Onboarding Tour** (قابل رد).

## 6. کیفیت و دسترس‌پذیری
- FR-PBE-50 [M] **بررسی‌کننده کیفیت** هنگام Publish: Alt، کنتراست، ترتیب Heading، لینک شکسته، Block پویا خارج از Context، Query سنگین.
- FR-PBE-51 [M] خود ویرایشگر با کیبورد قابل استفاده و Screen-reader-friendly (حداقل Layers و Inspector).
- FR-PBE-52 [M] مدیریت خطا: Crash یک Block کل Editor را نمی‌شکند (Error Boundary) و Draft محلی حفظ می‌شود.

## 7. NFR
- NFR-PBE-01 افزودن/جابه‌جایی Block روی سند ۵۰۰ Node بدون لگ محسوس (< ۱۰۰ms).
- NFR-PBE-02 بارگذاری اولیه Editor < ۳ ثانیه روی ارتباط معمولی.
- NFR-PBE-03 حجم Bundle اپ Editor کنترل‌شده و Code-split؛ Blockها Lazy Load.

## 8. معیار پذیرش
- ۵۰ مرحله Undo/Redo متوالی سند را دقیقاً به حالت اولیه برمی‌گرداند.
- بستن مرورگر در میانه ویرایش، Draft آخر را (≤ ۱۰ ثانیه عقب‌تر) بازیابی می‌کند.
- دو مدیر هم‌زمان روی یک صفحه، به‌جای بازنویسی، پیام قفل می‌گیرند.
- Publish با تصویر بدون Alt هشدار می‌دهد و با Block پویا خارج از Context رد می‌شود.
