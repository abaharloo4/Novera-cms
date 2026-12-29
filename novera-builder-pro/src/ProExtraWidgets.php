<?php

declare(strict_types=1);

namespace Novera\BuilderPro;

use App\PageBuilder\Domain\ControlSchema;
use App\PageBuilder\Domain\WidgetDefinition;

final class ProExtraWidgets
{
    /**
     * Return raw widget specifications so Pro stays independently testable without core autoloading.
     *
     * @return list<array{type: string, label: string, icon: string, elementorType: string, controls: array<string, array<string, mixed>>, supports: list<string>}>
     */
    public static function specs(): array
    {

        $specs = [
            // Dynamic & Site (10)
            ['pro.loop_grid', 'شبکه حلقه (Loop Grid)', 'layout-grid', 'loop-grid', ['columns' => ['type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6, 'responsive' => true], 'template_id' => ['type' => 'text', 'default' => ''], 'query' => ['type' => 'query', 'default' => []]], ['children']],
            ['pro.loop_carousel', 'اسلایدر حلقه (Loop Carousel)', 'gallery-horizontal', 'loop-carousel', ['slides' => ['type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6], 'template_id' => ['type' => 'text', 'default' => ''], 'autoplay' => ['type' => 'toggle', 'default' => false]], []],
            ['pro.taxonomy_filter', 'فیلتر دسته‌بندی', 'filter', 'taxonomy-filter', ['taxonomy' => ['type' => 'text', 'default' => 'category'], 'target_loop' => ['type' => 'text', 'default' => '']], []],
            ['pro.nav_menu', 'منوی ناوبری', 'menu', 'nav-menu', ['menu_slug' => ['type' => 'text', 'default' => 'main'], 'layout' => ['type' => 'select', 'default' => 'horizontal', 'options' => [['label' => 'افقی', 'value' => 'horizontal'], ['label' => 'عمودی', 'value' => 'vertical']]]], []],
            ['pro.mega_menu', 'مگا منو', 'panel-top', 'mega-menu', ['menu_slug' => ['type' => 'text', 'default' => 'main']], ['children']],
            ['pro.off_canvas', 'پنل کناری (Off-Canvas)', 'panel-right', 'off-canvas', ['side' => ['type' => 'select', 'default' => 'start', 'options' => [['label' => 'شروع', 'value' => 'start'], ['label' => 'پایان', 'value' => 'end']]], 'trigger_label' => ['type' => 'text', 'default' => 'باز کردن']], ['children']],
            ['pro.search', 'جست‌وجو', 'search', 'search', ['placeholder' => ['type' => 'text', 'default' => 'جست‌وجو...'], 'live_results' => ['type' => 'toggle', 'default' => false]], []],
            ['pro.breadcrumbs', 'مسیر راهنما (Breadcrumbs)', 'chevrons-left', 'breadcrumbs', ['separator' => ['type' => 'text', 'default' => '/'], 'home_label' => ['type' => 'text', 'default' => 'خانه']], []],
            ['pro.portfolio', 'نمونه‌کارها (Portfolio)', 'briefcase', 'portfolio', ['columns' => ['type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6], 'filter_bar' => ['type' => 'toggle', 'default' => true]], []],
            ['pro.gallery_pro', 'گالری حرفه‌ای (Pro)', 'images', 'gallery', ['images' => ['type' => 'gallery', 'default' => ''], 'columns' => ['type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6], 'layout' => ['type' => 'select', 'default' => 'grid', 'options' => [['label' => 'Grid', 'value' => 'grid'], ['label' => 'Masonry', 'value' => 'masonry']]]], []],

            // Theme Elements (12)
            ['pro.site_logo', 'لوگوی سایت', 'image', 'theme-site-logo', ['url' => ['type' => 'url', 'default' => '/']], ['link']],
            ['pro.site_title', 'عنوان سایت', 'heading', 'theme-site-title', ['tag' => ['type' => 'select', 'default' => 'h1', 'options' => [['label' => 'H1', 'value' => 'h1'], ['label' => 'H2', 'value' => 'h2'], ['label' => 'Span', 'value' => 'span']]]], ['dynamic']],
            ['pro.page_title', 'عنوان صفحه', 'heading', 'theme-page-title', ['tag' => ['type' => 'select', 'default' => 'h1', 'options' => [['label' => 'H1', 'value' => 'h1'], ['label' => 'H2', 'value' => 'h2']]]], ['dynamic']],
            ['pro.post_title', 'عنوان نوشته', 'heading', 'theme-post-title', ['tag' => ['type' => 'select', 'default' => 'h1', 'options' => [['label' => 'H1', 'value' => 'h1'], ['label' => 'H2', 'value' => 'h2']]]], ['dynamic']],
            ['pro.archive_title', 'عنوان آرشیو', 'heading', 'theme-archive-title', ['include_context' => ['type' => 'toggle', 'default' => true]], ['dynamic']],
            ['pro.post_excerpt', 'چکیده نوشته', 'align-right', 'theme-post-excerpt', ['length' => ['type' => 'number', 'default' => 160, 'min' => 20, 'max' => 600]], ['dynamic']],
            ['pro.post_content', 'محتوای نوشته', 'file-text', 'theme-post-content', [], ['dynamic']],
            ['pro.featured_image', 'تصویر شاخص', 'image', 'theme-post-featured-image', ['fallback' => ['type' => 'media', 'default' => '']], ['dynamic']],
            ['pro.author_box', 'جعبه نویسنده', 'user', 'author-box', ['show_bio' => ['type' => 'toggle', 'default' => true]], ['dynamic']],
            ['pro.post_info', 'اطلاعات نوشته', 'info', 'post-info', ['show_date' => ['type' => 'toggle', 'default' => true], 'show_author' => ['type' => 'toggle', 'default' => true]], ['dynamic']],
            ['pro.post_navigation', 'ناوبری نوشته قبلی/بعدی', 'arrow-left-right', 'post-navigation', ['prev_label' => ['type' => 'text', 'default' => 'قبلی'], 'next_label' => ['type' => 'text', 'default' => 'بعدی']], []],
            ['pro.post_comments', 'دیدگاه‌های نوشته', 'message-square', 'post-comments', ['title' => ['type' => 'text', 'default' => 'دیدگاه‌ها']], []],

            // Marketing & Interactive (5)
            ['pro.login', 'فرم ورود', 'log-in', 'login', ['action' => ['type' => 'url', 'default' => '/login'], 'submit_label' => ['type' => 'text', 'default' => 'ورود'], 'show_remember' => ['type' => 'toggle', 'default' => true]], []],
            ['pro.flip_box', 'کارت چرخان (Flip Box)', 'repeat', 'flip-box', ['front_title' => ['type' => 'text', 'default' => ''], 'front_text' => ['type' => 'textarea', 'default' => ''], 'back_title' => ['type' => 'text', 'default' => ''], 'back_text' => ['type' => 'textarea', 'default' => '']], []],
            ['pro.share_buttons', 'دکمه‌های اشتراک‌گذاری', 'share-2', 'share-buttons', ['url' => ['type' => 'url', 'default' => ''], 'networks' => ['type' => 'text', 'default' => 'telegram,eitaa,whatsapp']], []],
            ['pro.blockquote', 'نقل‌قول برجسته', 'quote', 'blockquote', ['quote' => ['type' => 'textarea', 'default' => ''], 'author' => ['type' => 'text', 'default' => '']], []],
            ['pro.template', 'قالب ذخیره‌شده', 'layout-template', 'template', ['template_id' => ['type' => 'text', 'default' => '']], []],
        ];

        $out = [];
        foreach ($specs as [$type, $label, $icon, $elementorType, $controls, $supports]) {
            $out[] = [
                'type' => $type,
                'label' => $label,
                'icon' => $icon,
                'elementorType' => $elementorType,
                'controls' => $controls,
                'supports' => $supports,
            ];
        }

        return $out;
    }

    /**
     * @return list<WidgetDefinition>
     */
    public static function definitions(): array
    {
        $noop = static fn (array $settings, string $childrenHtml, string $class): string => '';
        $defs = [];
        foreach (self::specs() as $spec) {
            $defs[] = new WidgetDefinition(
                type: $spec['type'],
                label: $spec['label'],
                category: 'pro',
                icon: $spec['icon'],
                keywords: [$spec['type'], $spec['label']],
                tier: WidgetDefinition::TIER_PRO,
                isDynamic: true,
                controls: ControlSchema::normalize($spec['controls']),
                parts: ['root' => '.nb-'.str_replace('.', '-', $spec['type'])],
                supports: $spec['supports'],
                renderer: $noop,
                elementorType: $spec['elementorType'],
            );
        }

        return $defs;
    }
}
