# Plan
- وضعیت: `ThemeBuilderBridge` و resolver Pro هست ولی هیچ‌جا صدا زده نمی‌شود؛ `StorefrontController` فقط سند با slug را می‌خواند.
- قالب = `builder_documents` با `type` بالا (همان انتشار و revision). `builder_templates` فقط کتابخانه بماند.
- جدول جدید `builder_template_conditions(id, document_id, mode include|exclude, rule string, object_id nullable, priority)`؛ بدون ENUM.
- resolver اصلی به Core منتقل شود: `app/PageBuilder/Theme/{TemplateTypeRegistry,ConditionRegistry,ThemeResolver,RenderContext}.php`.
- ترتیب رندر: context → header/footer/body → hydrate داده‌ی پویا → layout تم با `@hasSection` fallback.
- ویجت پویا در زمان کامپایل slot شود، نه مقدار ثابت.
- `post-content` با محافظ recursion.
