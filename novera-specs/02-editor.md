# ادیتور

| بخش | الزام | الان [از کد] |
|---|---|---|
| Panel ویجت‌ها | دسته، جست‌وجو، علاقه‌مندی، قفل Pro، drag & drop | LibraryPanel هست |
| Panel تنظیمات | تب Content/Style/Advanced، سوئیچ دستگاه و state | InspectorPanel هست |
| Canvas | رندر واقعی، drop indicator، دستگیره‌ی اندازه و padding، ویرایش درجا | CanvasFrame هست |
| Topbar | دستگاه‌ها، عرض دلخواه، preview، ذخیره/انتشار، تنظیمات صفحه | هست |
| Structure | درخت، drag، rename، مخفی، قفل | LayersTree هست |
| Context menu | edit, duplicate, copy, paste, paste style, reset style, save as template, delete | **[بررسی]** |
| Finder (Ctrl+E) | پرش به صفحه، قالب، تنظیمات | FinderModal هست |
| History | actions و revisions با پیش‌نمایش و بازگردانی | API هست |
| Autosave | هر 60 ثانیه، بازیابی بعد از بسته‌شدن | **[بررسی]** |
| قفل هم‌زمان | هشدار و take over | نیست |
| Template Library | blocks, pages, my templates, import/export | بخشی هست |
| Notes (Pro) | یادداشت روی عنصر با mention | نیست |
| Onboarding و حالت تاریک پنل | اختیاری | نیست |

## میانبرها
Ctrl+Z / Ctrl+Shift+Z، Ctrl+C / V / Shift+V، Ctrl+D، Delete، Ctrl+S، Ctrl+P، Ctrl+I (Structure)، Ctrl+Shift+M (دستگاه)، Ctrl+E.

## افزودن ساختار
انتخاب Flexbox یا Grid، سپس preset ستون‌ها (ColumnPresetPicker موجود).

## معیار پایان (Playwright)
ساخت → container دوستونه → drag سه ویجت → استایل هر دستگاه → undo → انتشار → صفحه‌ی عمومی همان است و خطای CSP ندارد.
