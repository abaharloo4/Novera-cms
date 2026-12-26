<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Content\Actions\ContentTypeManager;
use App\Content\Actions\EntryManager;
use App\Content\Models\Entry;
use App\Content\Models\Menu;
use App\Content\Models\MenuItem;
use App\Content\Models\PostType;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Models\BuilderDocument;
use App\SeoSearch\Contracts\SearchProviderInterface;
use Illuminate\Database\Seeder;

final class DemoSeeder extends Seeder
{
    public function run(
        ContentTypeManager $contentTypes,
        DocumentService $builderDocs,
        EntryManager $entries,
        SearchProviderInterface $search,
    ): void {
        $contentTypes->seedBuiltInTypes();
        $contentTypes->registerPostType(
            slug: 'portfolio',
            singularLabel: 'نمونه‌کار',
            pluralLabel: 'نمونه‌کارها',
            icon: 'heroicon-o-briefcase',
        );

        $homePayload = [
            'schema_version' => 1,
            'type' => 'page',
            'sections' => [
                [
                    'id' => 'hero',
                    'type' => 'section',
                    'style' => [
                        'background' => ['$token' => 'color.surface'],
                        'padding_block' => ['desktop' => 64, 'mobile' => 32],
                        'padding_inline' => ['desktop' => 40, 'mobile' => 20],
                        'border_radius' => 12,
                        'margin_block' => 24,
                    ],
                    'children' => [[
                        'id' => 'hero_grid',
                        'type' => 'container',
                        'settings' => ['layout' => 'grid', 'columns' => ['desktop' => 1, 'mobile' => 1], 'gap' => 20],
                        'children' => [
                            ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'معماری هوشمند برای ساخت وب‌سایت و فروشگاه با نوورا CMS', 'level' => 1]],
                            ['id' => 'intro', 'type' => 'rich_text', 'settings' => ['html' => '<p>هسته مدیریت محتوای بومی، سبک و ماژولار با صفحه‌ساز بصری زنده، ساختار انواع محتوای سفارشی (CPT) و پشتیبانی کامل از تایپوگرافی فارسی Estedad، آماده اجرا روی هاست اشتراکی و سرور اختصاصی.</p>']],
                            ['id' => 'cta', 'type' => 'button', 'settings' => ['label' => 'ورود به پنل مدیریت و صفحه‌ساز', 'url' => '/admin', 'target' => '_self']],
                        ],
                    ]],
                ],
                [
                    'id' => 'features',
                    'type' => 'section',
                    'style' => ['margin_block' => 32],
                    'children' => [[
                        'id' => 'features_grid',
                        'type' => 'container',
                        'settings' => ['layout' => 'grid', 'columns' => ['desktop' => 3, 'mobile' => 1], 'gap' => 20],
                        'children' => [
                            ['id' => 'f1', 'type' => 'rich_text', 'settings' => ['html' => '<h3>صفحه‌ساز بصری ایزوله</h3><p>طراحی زنده صفحات با پیش‌نمایش دسکتاپ، تبلت و موبایل، تنظیمات ریسپانسیو و ۱۰۰ مرحله بازگردانی (Undo/Redo).</p>']],
                            ['id' => 'f2', 'type' => 'rich_text', 'settings' => ['html' => '<h3>محتوای ساختاریافته (CPT)</h3><p>تعریف انواع نوشته، فیلدهای سفارشی، دسته‌بندی‌ها و منوهای پویا بدون نیاز به کدنویسی مجدد.</p>']],
                            ['id' => 'f3', 'type' => 'rich_text', 'settings' => ['html' => '<h3>امنیت CSP و سئو بومی</h3><p>خروجی بهینه HTML و CSS کامپایل‌شده، ریدایرکت ۳۰۱، نقشه سایت و سیاست امنیتی سخت‌گیرانه.</p>']],
                        ],
                    ]],
                ],
            ],
        ];

        $existingHome = BuilderDocument::query()->where('slug', 'home')->where('locale', 'fa')->first();
        if ($existingHome === null) {
            $home = $builderDocs->create(
                title: 'صفحه اصلی — نوورا CMS',
                docType: 'page',
                locale: 'fa',
                slug: 'home',
                initialPayload: $homePayload,
                authorId: null,
            );
            $builderDocs->publish($home, null);
        } else {
            $builderDocs->saveDraft($existingHome, $homePayload, false, null);
            $builderDocs->publish($existingHome, null);
        }

        if (! Menu::query()->where('location', 'header')->exists()) {
            $header = Menu::query()->create(['slug' => 'header-main', 'location' => 'header', 'locale' => 'fa', 'name' => 'منوی اصلی']);
            foreach ([
                ['خانه', '/', 1],
                ['وبلاگ', '/blog', 2],
                ['پنل مدیریت', '/admin', 3],
            ] as [$label, $url, $order]) {
                MenuItem::query()->create(['menu_id' => $header->id, 'label' => $label, 'url' => $url, 'target' => '_self', 'sort_order' => $order]);
            }
        }

        $postType = PostType::query()->where('slug', 'post')->first();
        if ($postType !== null && Entry::query()->where('post_type_id', $postType->id)->count() === 0) {
            $entry = $entries->create(
                $postType,
                'fa',
                'شروع کار با نوورا CMS',
                'getting-started-novera',
                '<p>نوورا CMS به شما امکان می‌دهد بدون نیاز به دانش پیچیده سرور، سایت خود را با صفحه‌ساز بصری بسازید.</p>',
                'آشنایی با ساختار هسته، صفحه‌ساز و نصب روی سی‌پنل',
                [],
                'published',
                null,
            );
            $search->index('post', (string) $entry->id, 'fa', 'شروع کار با نوورا CMS', 'getting-started-novera', 'نوورا CMS', '/post/getting-started-novera');
        }
    }
}
