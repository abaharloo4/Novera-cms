# Plan
- `WidgetDefinition` دو فیلد `styles` و `script` بگیرد. کامپایلر فهرست typeهای صفحه را جمع کند؛ جایگزین `str_contains($html, ...)` در `CompilerService::baseBlockRules()`.
- هر JS ویجت یک entry جدا در Vite؛ `defer`؛ بدون وابستگی مگر ضروری. اولویت با HTML/CSS (`details`, `scroll-snap`).
- CSS کامپایل‌شده به فایل `storage/app/public/builder/{doc}-{hash}.css` با cache بلند؛ تنظیم `css_print_method` حالت internal را هم بدهد.
- dedupe قاعده‌های یکسان؛ خروجی نداشتن برای مقدار پیش‌فرض.
- تصویر: `width/height`, `srcset`, `sizes`, lazy به‌جز اولین تصویر (`fetchpriority=high`).
- cache خروجی بر اساس `content_hash`؛ محتوای مشروط و فرم (CSRF) cache نشود.
