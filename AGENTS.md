# دستور کار Agent — Novera CMS

اول بخوان: `.specify/memory/constitution.md`، سپس `spec.md`، `plan.md`، `checklist.md`، `tasks.md` همان فاز.

## ترتیب
011 → 012 → 013 → 014. فاز بعد تا سبز شدن checklist فاز قبل شروع نمی‌شود.

## قانون هر تسک
1. فقط یک تسک. اول تست Red و خروجی شکستش را نشان بده.
2. کمترین تغییر لازم. خارج از تسک چیزی اضافه، حذف یا جابه‌جا نکن.
3. تست سبز، سپس در `novera-core`: `php artisan test`، `vendor/bin/pint --test`، `vendor/bin/phpstan analyse`؛ اگر JS تغییر کرد `npx tsc --noEmit && npx vitest run && npm run build`.
4. تست روی MySQL/MariaDB هم اجرا شود، نه فقط SQLite.
5. تیک `tasks.md`، یک commit با شناسه‌ی تسک (`011-T01: ...`).
6. تیک فقط وقتی که رفتار با درخواست HTTP یا مرورگر دیده شده؛ وجود کلاس کافی نیست.

## ممنوع
- حذف یا بازنویسی فایل‌های `novera-specs/` و `specs/` قدیمی.
- کار روی `novera-commerce/`.
- CDN، فونت یا اسکریپت خارجی. کتابخانه فقط local و bundle‌شده.
- inline script و `style=""`؛ شل کردن CSP.
- skip کردن یا ضعیف کردن تست.

اگر تسک با کد واقعی نمی‌خواند، توقف کن و گزارش بده.
