import type { ViewportMode } from '../../types';

export const VIEWPORT_WIDTHS: Record<ViewportMode, string> = {
    desktop: '100%',
    tablet: '768px',
    mobile: '390px',
};

export const VIEWPORT_LABELS: Record<ViewportMode, string> = {
    desktop: 'دسکتاپ',
    tablet: 'تبلت',
    mobile: 'موبایل',
};

export const CATEGORY_LABELS: Record<string, string> = {
    layout: 'چیدمان و ساختار',
    basic: 'بلوک‌های پایه',
    media: 'رسانه و نقشه',
    pro: 'بلوک‌های پرو (Pro)',
};

export const SETTING_LABELS: Record<string, string> = {
    tag: 'تگ HTML',
    layout: 'نوع چیدمان',
    columns: 'تعداد ستون',
    gap: 'فاصله ستون‌ها (px)',
    text: 'متن',
    level: 'سطح تیتر (۱ تا ۶)',
    html: 'محتوای HTML',
    src: 'نشانی تصویر',
    alt: 'متن جایگزین تصویر',
    label: 'متن دکمه',
    url: 'نشانی لینک',
    target: 'نحوه باز شدن',
    height: 'ارتفاع (پیکسل)',
    symbol: 'نماد / آیکون',
    size: 'اندازه (پیکسل)',
    items: 'آیتم‌ها (هر خط یک مورد)',
    icon: 'آیکون لیست',
    video_hash: 'شناسه ویدئوی آپارات',
    slug: 'شناسه فرم',
    images: 'آدرس تصاویر (هر خط یک لینک)',
    address: 'آدرس روی نقشه',
    lat: 'عرض جغرافیایی',
    lng: 'طول جغرافیایی',
    enamad_url: 'لینک اینماد',
    samandehi_url: 'لینک ساماندهی',
    poster: 'تصویر کاور ویدئو',
    post_type: 'نوع محتوا',
    limit: 'تعداد نمایش',
    slides: 'اسلایدها (عنوان|توضیح)',
    autoplay: 'زمان تعویض خودکار (ms)',
    title: 'عنوان',
    description: 'توضیحات',
    price: 'قیمت',
    features: 'ویژگی‌ها (هر خط یک مورد)',
    quote: 'متن دیدگاه',
    author: 'نام نویسنده',
    role: 'سمت / نقش',
    variant: 'نوع نمایش',
    message: 'متن پیام',
    value: 'مقدار',
    suffix: 'پسوند',
    percent: 'درصد',
    rating: 'امتیاز',
    max: 'حداکثر امتیاز',
    anchor_id: 'شناسه لنگر',
    submit_label: 'متن دکمه ارسال',
    target_date: 'تاریخ هدف (YYYY-MM-DD)',
};

export const PRO_SHOWCASE_BLOCKS: Array<{ type: string; label: string }> = [
    { type: 'pro.posts_grid', label: 'شبکه نوشته‌های پویا' },
    { type: 'pro.loop_grid', label: 'شبکه حلقه (Loop Grid)' },
    { type: 'pro.slider', label: 'اسلایدر حرفه‌ای' },
    { type: 'pro.pricing_table', label: 'جدول تعرفه‌ها' },
    { type: 'pro.price_list', label: 'لیست قیمت و منو' },
    { type: 'pro.countdown', label: 'شمارش معکوس' },
    { type: 'pro.animated_headline', label: 'تیتر انیمیشنی' },
    { type: 'pro.call_to_action', label: 'باکس فراخوان اقدام' },
    { type: 'pro.table_of_contents', label: 'فهرست مطالب خودکار' },
];

export const BLOCK_TYPE_LABELS: Record<string, string> = {
    section: 'بخش (Section)',
    container: 'کانتینر (Flex/Grid)',
    menu_anchor: 'لنگر منو',
    heading: 'تیتر',
    rich_text: 'متن غنی',
    image: 'تصویر',
    button: 'دکمه',
    divider: 'جداکننده',
    spacer: 'فاصله‌گذار',
    safe_html: 'HTML امن',
    video: 'ویدئو',
    embed: 'جاسازی امن',
    aparat: 'ویدئوی آپارات',
    form: 'فرم',
    icon: 'آیکون',
    icon_list: 'فهرست آیکون‌دار',
    image_box: 'جعبه تصویر',
    icon_box: 'جعبه آیکون',
    accordion: 'آکاردئون',
    tabs: 'تب‌ها',
    toggle: 'بخش بازشو',
    alert: 'کادر پیام',
    counter: 'شمارنده',
    progress: 'نوار پیشرفت',
    testimonial: 'نظر مشتری',
    social_icons: 'شبکه‌های اجتماعی',
    star_rating: 'امتیاز ستاره‌ای',
    gallery: 'گالری تصاویر',
    map: 'نقشه',
    trust_badges: 'نمادهای اعتماد',
};

export const TECHNICAL_BLOCK_TYPES = new Set(['safe_html', 'embed', 'menu_anchor']);

export function escapeHtml(raw: string): string {
    return raw.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}
