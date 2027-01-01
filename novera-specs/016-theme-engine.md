# SPEC-016: Theme Engine & Customizer
Priority: M | Depends: 012, 013, 001 | Module: `Themes`

## 1. هدف
قالب به‌عنوان «بسته پیش‌فرض» طراحی (D-02): Tokens، Templateها، Blockها و View؛ مستقل از منطق تجاری؛ با Customizer و Setup Wizard.

## 2. ساختار بسته
```
extensions/themes/<id>/
  theme.json        # Manifest
  tokens.json       # Design Tokens پیش‌فرض + پالت‌ها
  templates/        # سندهای Builder پیش‌فرض (JSON)
  blocks/           # Blockهای اختصاصی قالب
  views/            # Blade (layouts, partials, fallback)
  assets/, resources/, config/
  starter-kits/     # داده نمونه (اختیاری)
```

## 3. نیازمندی‌ها
**Manifest و چرخه**
- FR-THM-01 [M] Manifest: ID، نام، نسخه، نویسنده، حداقل Core، وابستگی، Featureهای پشتیبانی‌شده، Screenshot، **Settings Schema**، لایسنس.
- FR-THM-02 [M] نصب (ZIP/پوشه)، اعتبارسنجی، فعال‌سازی، حذف؛ فقط یک Theme فعال؛ تغییر Theme بدون از دست رفتن Customizationهای سازگار با Tokens.
- FR-THM-03 [M] **Child Theme**: Override انتخابی Templateها/Viewها/Tokenها بدون ویرایش والد.
- FR-THM-04 [M] RTL/LTR اجباری؛ Mobile-first؛ استاندارد دسترس‌پذیری (کنتراست، Focus، Skip Link).

**لایه‌بندی (D-02)**
- FR-THM-10 [M] Resolution: Page Override ← Site Customization ← Child ← Theme Default ← Core Fallback.
- FR-THM-11 [M] Theme فقط از **Storefront ViewModel** داده می‌گیرد؛ دسترسی مستقیم به Repository/Payment/Inventory ممنوع (Architecture Test + Blade Directive Allowlist).
- FR-THM-12 [M] Theme می‌تواند Block، Template، Token و Component ثبت کند.

**Customizer (Appearance)**
- FR-THM-20 [M] Design Tokens: رنگ‌ها، تایپوگرافی، مقیاس فاصله، شعاع، سایه، Breakpointها، عرض کانتینر.
- FR-THM-21 [M] **کتابخانه فونت**: آپلود/افزودن فونت (WOFF2) با ذخیره محلی، Subset فارسی/لاتین، `font-display`؛ فونت‌های فارسی پیش‌فرض بسته (بدون CDN خارجی).
- FR-THM-22 [M] پالت‌های رنگ و **حالت تاریک** (Token دوگانه، سوئیچ کاربر/سیستم).
- FR-THM-23 [M] تنظیمات Header/Footer/صفحه محصول/دسته با ویرایش بصری (Global Sections و Templateها).
- FR-THM-24 [M] پیش‌نمایش زنده تغییرات و **Publish/Discard**.
- FR-THM-25 [M] **Custom CSS/JS مدیریت‌شده** سراسری (JS فقط با `builder.raw_code`)، با لاگ نسخه.
- FR-THM-26 [V2] Import/Export تنظیمات و Tokens؛ White-label (حذف برند Novera در پنل/Storefront).

**Setup Wizard و Starter Kit**
- FR-THM-30 [M] Wizard نصب: انتخاب نوع فروشگاه (پوشاک، دیجیتال، لوازم‌خانگی، عمده‌فروشی، ...) → Theme/Tokens/Templateها/دسته‌ها/روش‌های ارسال و پرداخت پیشنهادی.
- FR-THM-31 [M] **داده نمونه** (محصول/دسته/صفحه) قابل حذف یک‌کلیکی.
- FR-THM-32 [V2] Starter Kitهای متعدد و بازار.

**کارایی**
- FR-THM-40 [M] بهینه‌سازی تصویر خودکار و `srcset`؛ [V2] AVIF و ادغام CDN.
- FR-THM-41 [M] Asset Pipeline: Minify، Hash، Preload فونت، Critical CSS (SPEC-012).

## 4. قوانین
- BR-THM-01 Theme حذف‌شدنی است بدون حذف محتوا/Templateهای کاربر (به Theme پیش‌فرض Core برمی‌گردد).
- BR-THM-02 Customizer هرگز Class/Selector سراسری برنمی‌گرداند که با Blockهای کاربر تداخل کند (Scoped CSS).
- BR-THM-03 قالب شخص ثالث هشدار امنیتی دارد و PHP/Blade آن مانند کد مورداعتماد است (D-05/D-06).

## 5. داده
`themes`، `theme_settings`، `theme_tokens`(Override کاربر)، `theme_fonts`، `custom_assets`، `starter_kits`.

## 6. Event
`theme.activated`، `theme.settings_updated`.

## 7. معیار پذیرش
- تعویض Theme: Tokenهای کاربر (رنگ برند) حفظ و Templateهای Override‌شده بدون خطا باقی می‌ماند.
- Child Theme با Override یک View و Update والد، Override را حفظ می‌کند.
- Architecture Test دسترسی Blade به Repository را رد می‌کند.
- صفحه خانه بدون هیچ درخواست خارجی (فونت/CDN) بارگذاری می‌شود.
