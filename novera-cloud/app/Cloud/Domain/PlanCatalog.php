<?php

declare(strict_types=1);

namespace App\Cloud\Domain;

final class PlanCatalog
{
    /**
     * @return array<string, array{
     *   slug: string,
     *   name: string,
     *   tagline: string,
     *   price_toman: int,
     *   price_label: string,
     *   seat_limit: int,
     *   entitlements: list<string>,
     *   features: list<string>,
     *   highlighted: bool
     * }>
     */
    public static function all(): array
    {
        return [
            'builder-pro-single' => [
                'slug' => 'builder-pro-single',
                'name' => 'صفحه‌ساز پرو (تک‌سایت)',
                'tagline' => 'مناسب کسب‌وکارها و سایت‌های شرکتی و شخصی',
                'price_toman' => 1_490_000,
                'price_label' => '۱,۴۹۰,۰۰۰ تومان',
                'seat_limit' => 1,
                'entitlements' => ['builder-pro'],
                'features' => [
                    '۱۵ بلوک پیشرفته صفحه‌ساز پرو (فرم‌ساز، اسلایدر، تعرفه، تایمر، نماد اعتماد و...)',
                    'برچسب‌های پویا، شروط نمایش و قالب‌ساز (Theme Builder)',
                    'حالت امن مشتری برای جلوگیری از به‌هم‌ریختگی طراحی',
                    'فعالسازی روی ۱ دامنه اصلی + دامنه‌های تست لوکال',
                    'یک سال آپدیت مستقیم از کلود و پشتیبانی',
                ],
                'highlighted' => false,
            ],
            'commerce-suite' => [
                'slug' => 'commerce-suite',
                'name' => 'بسته کامل فروشگاه‌ساز + پرو',
                'tagline' => 'پکیج جامع فروش آنلاین با شاپرک، سبد خرید و صفحه‌ساز پرو',
                'price_toman' => 2_990_000,
                'price_label' => '۲,۹۹۰,۰۰۰ تومان',
                'seat_limit' => 1,
                'entitlements' => ['builder-pro', 'commerce'],
                'features' => [
                    'تمام امکانات صفحه‌ساز پرو + قالب‌ساز صفحه محصول و فروشگاه',
                    'افزونه کامل فروشگاه‌ساز نوورا (محصولات متغیر، موجودی، کد تخفیف)',
                    'اتصال آماده به درگاه‌های شاپرک / زرین‌پال و محاسبه هزینه ارسال',
                    'پنل مشتری، پیگیری سفارش و فاکتور رسمی',
                    'یک سال آپدیت ابری و پشتیبانی فنی اولویت‌دار',
                ],
                'highlighted' => true,
            ],
            'builder-pro-agency' => [
                'slug' => 'builder-pro-agency',
                'name' => 'بسته آژانسی (۵ سایت)',
                'tagline' => 'برای طراحان وب و آژانس‌های دیجیتال مارکتینگ',
                'price_toman' => 4_900_000,
                'price_label' => '۴,۹۰۰,۰۰۰ تومان',
                'seat_limit' => 5,
                'entitlements' => ['builder-pro', 'commerce'],
                'features' => [
                    'لایسنس مشترک صفحه‌ساز پرو + فروشگاه‌ساز برای ۵ دامنه مستقل',
                    'مدیریت و انتقال خودکار دامنه‌ها از پرتال آژانسی',
                    'آپدیت مرکزی ابری برای تمام پروژه‌های مشتریان',
                    'حالت امن مشتری برای تحویل مطمئن پروژه به کارفرما',
                ],
                'highlighted' => false,
            ],
        ];
    }

    /**
     * @return array{
     *   slug: string,
     *   name: string,
     *   tagline: string,
     *   price_toman: int,
     *   price_label: string,
     *   seat_limit: int,
     *   entitlements: list<string>,
     *   features: list<string>,
     *   highlighted: bool
     * }|null
     */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }
}
