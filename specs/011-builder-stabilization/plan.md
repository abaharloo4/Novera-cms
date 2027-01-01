# Plan

| مورد | علت (تأییدشده با اجرا مگر ذکر شود) | راه |
|---|---|---|
| افزونه | در `booting` اتصال Eloquent null است و `canQueryPlugins()` false می‌دهد | در ابتدای closure در `PluginsServiceProvider`: `Model::setConnectionResolver($this->app->make('db'));` (آزموده شد) |
| import | `DocumentService::createDocument()` وجود ندارد | استفاده از `create()` |
| tabs | `data-nv-tabs` هیچ JS ندارد | component در `resources/js` با Alpine CSP یا JS ساده |
| form | فقط `<!-- @novera:slot:id -->` می‌ماند و کسی پرش نمی‌کند | renderer سروری روی filter `builder.render.slot`؛ route موجود `POST /forms/{slug}` |
| نصب | فایل sqlite نیست | ساخت فایل و مسیر absolute |
| restore | بکاپ `storage.zip`، Restore دنبال `storage.tar` [از کد] | یکسان‌سازی |
| Pro منقضی | بلاک ثبت نمی‌شود و کامپایل placeholder خالی می‌دهد | renderer همیشه ثبت شود؛ فقط ساخت و ویرایش قفل شود |
