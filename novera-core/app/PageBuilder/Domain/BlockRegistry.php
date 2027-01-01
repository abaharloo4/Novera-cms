<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class BlockRegistry
{
    /** @var array<string, BlockDefinition> */
    private array $blocks = [];

    /** @var array<string, WidgetDefinition> */
    private array $widgets = [];

    public function __construct()
    {
        $this->registerCoreBlocks();
    }

    public function register(BlockDefinition $definition): void
    {
        $this->blocks[$definition->type] = $definition;
        $this->widgets[$definition->type] = WidgetDefinition::fromBlockDefinition($definition);
    }

    public function registerWidget(WidgetDefinition $widget): void
    {
        $this->widgets[$widget->type] = $widget;
        $this->blocks[$widget->type] = $widget->toBlockDefinition();
    }

    public function get(string $type): ?BlockDefinition
    {
        return $this->blocks[$type] ?? null;
    }

    public function getWidget(string $type): ?WidgetDefinition
    {
        return $this->widgets[$type] ?? null;
    }

    /**
     * @return array<string, BlockDefinition>
     */
    public function all(): array
    {
        return $this->blocks;
    }

    /**
     * @return array<string, WidgetDefinition>
     */
    public function allWidgets(): array
    {
        return $this->widgets;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toEditorMetadata(): array
    {
        $items = [];
        foreach ($this->widgets as $widget) {
            $items[] = $widget->toEditorMetadata();
        }

        return $items;
    }

    private function registerCoreBlocks(): void
    {
        $this->registerWidget(new WidgetDefinition(
            type: 'section',
            label: 'بخش (Section)',
            category: 'layout',
            icon: 'layout-section',
            keywords: ['section', 'بخش', 'row'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'tag' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'ساختار بخش',
                    'default' => 'section',
                    'options' => [
                        ['label' => 'Section', 'value' => 'section'],
                        ['label' => 'Header', 'value' => 'header'],
                        ['label' => 'Main', 'value' => 'main'],
                        ['label' => 'Footer', 'value' => 'footer'],
                        ['label' => 'Article', 'value' => 'article'],
                        ['label' => 'Div', 'value' => 'div'],
                    ],
                ],
            ]),
            parts: ['root' => '.nb-section'],
            supports: ['children'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $allowed = ['section', 'header', 'main', 'footer', 'article', 'div'];
                $rawTag = is_scalar($settings['tag'] ?? null) ? strtolower((string) $settings['tag']) : 'section';
                $tag = in_array($rawTag, $allowed, true) ? $rawTag : 'section';

                return sprintf('<%s class="nb-section %s">%s</%s>', $tag, $class, $childrenHtml, $tag);
            },
            elementorType: 'section',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'container',
            label: 'کانتینر (Grid/Flex)',
            category: 'layout',
            icon: 'layout-grid',
            keywords: ['container', 'flex', 'grid', 'کانتینر'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'html_tag' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'ساختار',
                    'label' => 'تگ HTML',
                    'default' => 'div',
                    'options' => [
                        ['label' => 'Div', 'value' => 'div'],
                        ['label' => 'Section', 'value' => 'section'],
                        ['label' => 'Header', 'value' => 'header'],
                        ['label' => 'Main', 'value' => 'main'],
                        ['label' => 'Footer', 'value' => 'footer'],
                        ['label' => 'Article', 'value' => 'article'],
                        ['label' => 'Aside', 'value' => 'aside'],
                    ],
                ],
                'content_width' => [
                    'type' => 'choose',
                    'tab' => 'content',
                    'section' => 'ساختار',
                    'label' => 'عرض محتوا',
                    'default' => 'boxed',
                    'options' => [
                        ['label' => 'Boxed', 'value' => 'boxed'],
                        ['label' => 'Full', 'value' => 'full'],
                    ],
                ],
                'layout' => [
                    'type' => 'choose',
                    'tab' => 'content',
                    'section' => 'چیدمان',
                    'default' => 'flex',
                    'options' => [
                        ['label' => 'Flex', 'value' => 'flex'],
                        ['label' => 'Grid', 'value' => 'grid'],
                    ],
                ],
                'direction' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'چیدمان',
                    'label' => 'جهت',
                    'default' => '',
                    'condition' => ['layout' => 'flex'],
                    'options' => [
                        ['label' => 'پیش‌فرض', 'value' => ''],
                        ['label' => 'افقی (Row)', 'value' => 'row'],
                        ['label' => 'عمودی (Column)', 'value' => 'column'],
                    ],
                ],
                'wrap' => [
                    'type' => 'toggle',
                    'tab' => 'content',
                    'section' => 'چیدمان',
                    'label' => 'شكست خط (Wrap)',
                    'default' => false,
                    'condition' => ['layout' => 'flex'],
                ],
                'columns' => [
                    'type' => 'responsive_number',
                    'tab' => 'content',
                    'section' => 'چیدمان',
                    'default' => 1,
                    'responsive' => true,
                    'condition' => ['layout' => 'grid'],
                ],
                'gap' => [
                    'type' => 'slider',
                    'tab' => 'content',
                    'section' => 'چیدمان',
                    'default' => 24,
                    'min' => 0,
                    'max' => 96,
                    'responsive' => true,
                ],
                'min_height' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'ابعاد',
                    'label' => 'حداقل ارتفاع (px)',
                    'default' => 0,
                    'min' => 0,
                    'max' => 1600,
                    'responsive' => true,
                ],
            ]),
            parts: ['root' => '.nb-container'],
            supports: ['children', 'link'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $allowed = ['div', 'section', 'header', 'main', 'footer', 'article', 'aside'];
                $rawTag = is_scalar($settings['html_tag'] ?? null) ? strtolower((string) $settings['html_tag']) : 'div';
                $tag = in_array($rawTag, $allowed, true) ? $rawTag : 'div';
                $widthClass = ($settings['content_width'] ?? 'boxed') === 'full' ? ' nb-container-full' : ' nb-container-boxed';

                return sprintf('<%s class="nb-container%s %s">%s</%s>', $tag, $widthClass, $class, $childrenHtml, $tag);
            },
            elementorType: 'container',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'heading',
            label: 'تیتر',
            category: 'basic',
            icon: 'heading',
            keywords: ['heading', 'title', 'تیتر', 'عنوان'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'text' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'محتوای تیتر',
                    'default' => 'عنوان جدید',
                    'dynamic' => true,
                ],
                'level' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'محتوای تیتر',
                    'default' => '2',
                    'options' => [
                        ['label' => 'H1 (عنوان اصلی)', 'value' => '1'],
                        ['label' => 'H2', 'value' => '2'],
                        ['label' => 'H3', 'value' => '3'],
                        ['label' => 'H4', 'value' => '4'],
                        ['label' => 'H5', 'value' => '5'],
                        ['label' => 'H6', 'value' => '6'],
                    ],
                ],
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'محتوای تیتر',
                    'label' => 'لینک تیتر (اختیاری)',
                    'default' => '',
                    'dynamic' => true,
                ],
                'size' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'محتوای تیتر',
                    'label' => 'اندازه پیش‌فرض',
                    'default' => '',
                    'options' => [
                        ['label' => 'پیش‌فرض', 'value' => ''],
                        ['label' => 'کوچک', 'value' => 'small'],
                        ['label' => 'متوسط', 'value' => 'medium'],
                        ['label' => 'بزرگ', 'value' => 'large'],
                        ['label' => 'خیلی بزرگ', 'value' => 'xl'],
                    ],
                ],
            ]),
            parts: ['title' => '.nb-heading'],
            supports: ['dynamic', 'link'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $level = is_numeric($settings['level'] ?? null) ? max(1, min(6, (int) $settings['level'])) : 2;
                $text = e(is_scalar($settings['text'] ?? null) ? (string) $settings['text'] : '');
                $sizeRaw = is_scalar($settings['size'] ?? null) ? strtolower((string) $settings['size']) : '';
                $sizeClass = in_array($sizeRaw, ['small', 'medium', 'large', 'xl'], true) ? " nb-heading-{$sizeRaw}" : '';
                $url = ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '');
                $inner = ($url !== '' && $url !== '#') ? '<a href="'.e($url)."\">{$text}</a>" : $text;

                return "<h{$level} class=\"nb-heading{$sizeClass} {$class}\">{$inner}</h{$level}>";
            },
            elementorType: 'heading',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'rich_text',
            label: 'متن غنی',
            category: 'basic',
            icon: 'align-right',
            keywords: ['text', 'editor', 'paragraph', 'متن'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'html' => [
                    'type' => 'richtext',
                    'tab' => 'content',
                    'section' => 'ویرایشگر متن',
                    'default' => '<p></p>',
                    'dynamic' => true,
                ],
                'drop_cap' => [
                    'type' => 'toggle',
                    'tab' => 'content',
                    'section' => 'ویرایشگر متن',
                    'label' => 'حرف اول بزرگ (Drop Cap)',
                    'default' => false,
                ],
                'columns' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'ستون‌بندی',
                    'label' => 'تعداد ستون متن',
                    'default' => 1,
                    'min' => 1,
                    'max' => 4,
                    'responsive' => true,
                ],
            ]),
            parts: ['content' => '.nb-richtext'],
            supports: ['dynamic'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $html = ContentSanitizer::sanitizeHtml(is_scalar($settings['html'] ?? null) ? (string) $settings['html'] : '');
                $dropClass = ! empty($settings['drop_cap']) ? ' nb-rich-dropcap' : '';

                return "<div class=\"nb-richtext{$dropClass} {$class}\">{$html}</div>";
            },
            elementorType: 'text-editor',
            styles: ['.nb-rich-dropcap p:first-of-type::first-letter { font-size: 2.5em; font-weight: 700; line-height: 1; padding-inline-end: 0.15em; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'image',
            label: 'تصویر',
            category: 'basic',
            icon: 'image',
            keywords: ['image', 'photo', 'media', 'تصویر', 'عکس'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'src' => [
                    'type' => 'media',
                    'tab' => 'content',
                    'section' => 'تصویر',
                    'default' => '',
                    'dynamic' => true,
                ],
                'alt' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'تصویر',
                    'default' => '',
                    'dynamic' => true,
                ],
                'caption' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'تصویر',
                    'label' => 'زیرنویس تصویر',
                    'default' => '',
                ],
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'لینک و Lightbox',
                    'label' => 'لینک تصویر (اختیاری)',
                    'default' => '',
                ],
                'lightbox' => [
                    'type' => 'toggle',
                    'tab' => 'content',
                    'section' => 'لینک و Lightbox',
                    'label' => 'باز شدن در Lightbox',
                    'default' => false,
                ],
            ]),
            parts: ['wrapper' => '.nb-image', 'image' => '.nb-image img', 'caption' => '.nb-image figcaption'],
            supports: ['dynamic', 'link'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $src = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['src'] ?? null) ? (string) $settings['src'] : ''));
                $alt = e(is_scalar($settings['alt'] ?? null) ? (string) $settings['alt'] : '');
                $caption = e(is_scalar($settings['caption'] ?? null) ? (string) $settings['caption'] : '');
                $lightboxAttr = ! empty($settings['lightbox']) ? ' data-nv-lightbox="true"' : '';
                $img = "<img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" decoding=\"async\"{$lightboxAttr}>";
                $url = ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '');
                $content = ($url !== '' && $url !== '#') ? '<a href="'.e($url)."\">{$img}</a>" : $img;
                $capHtml = $caption !== '' ? "<figcaption>{$caption}</figcaption>" : '';

                return "<figure class=\"nb-image {$class}\">{$content}{$capHtml}</figure>";
            },
            elementorType: 'image',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'button',
            label: 'دکمه',
            category: 'basic',
            icon: 'mouse-pointer',
            keywords: ['button', 'cta', 'link', 'دکمه'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'label' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'محتوای دکمه',
                    'default' => 'کلیک کنید',
                    'dynamic' => true,
                ],
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'محتوای دکمه',
                    'default' => '#',
                    'dynamic' => true,
                ],
                'target' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'لینک و رفتار',
                    'default' => '_self',
                    'options' => [
                        ['label' => 'همان صفحه', 'value' => '_self'],
                        ['label' => 'تب جدید', 'value' => '_blank'],
                    ],
                ],
                'variant' => [
                    'type' => 'choose',
                    'tab' => 'content',
                    'section' => 'محتوای دکمه',
                    'default' => 'primary',
                    'options' => [
                        ['label' => 'اصلی', 'value' => 'primary'],
                        ['label' => 'ثانویه', 'value' => 'secondary'],
                        ['label' => 'حاشیه‌دار', 'value' => 'outline'],
                        ['label' => 'ساده', 'value' => 'ghost'],
                    ],
                ],
            ]),
            parts: ['button' => '.nb-button'],
            supports: ['dynamic', 'link'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $label = e(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : '');
                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '#'));
                $rel = ($settings['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';
                $variantRaw = is_scalar($settings['variant'] ?? null) ? strtolower((string) $settings['variant']) : 'primary';
                $variant = in_array($variantRaw, ['primary', 'secondary', 'outline', 'ghost'], true) ? $variantRaw : 'primary';

                return "<a href=\"{$url}\" class=\"nb-button nb-button-{$variant} {$class}\"{$rel}>{$label}</a>";
            },
            elementorType: 'button',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'divider',
            label: 'جداکننده',
            category: 'basic',
            icon: 'minus',
            keywords: ['divider', 'hr', 'line', 'جداکننده'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: [],
            parts: ['line' => '.nb-divider'],
            supports: [],
            renderer: static fn (array $settings, string $childrenHtml, string $class): string => "<hr class=\"nb-divider {$class}\">",
            elementorType: 'divider',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'spacer',
            label: 'فاصله‌گذار',
            category: 'basic',
            icon: 'move-vertical',
            keywords: ['spacer', 'space', 'gap', 'فاصله'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'height' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'ابعاد',
                    'default' => 32,
                    'min' => 0,
                    'max' => 600,
                    'responsive' => true,
                ],
            ]),
            parts: ['root' => '.nb-spacer'],
            supports: [],
            renderer: static fn (array $settings, string $childrenHtml, string $class): string => "<div class=\"nb-spacer {$class}\" aria-hidden=\"true\"></div>",
            elementorType: 'spacer',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'safe_html',
            label: 'HTML امن',
            category: 'basic',
            icon: 'code',
            keywords: ['html', 'code', 'کد'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'html' => [
                    'type' => 'code',
                    'tab' => 'content',
                    'section' => 'کد HTML',
                    'default' => '',
                ],
            ]),
            parts: ['root' => '.nb-html'],
            supports: [],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $html = ContentSanitizer::sanitizeHtml(is_scalar($settings['html'] ?? null) ? (string) $settings['html'] : '');

                return "<div class=\"nb-html {$class}\">{$html}</div>";
            },
            elementorType: 'html',
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'video',
            label: 'ویدئو',
            category: 'media',
            icon: 'video',
            keywords: ['video', 'movie', 'ویدئو', 'فیلم'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'منبع ویدئو',
                    'default' => '',
                    'dynamic' => true,
                ],
                'source' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'منبع ویدئو',
                    'label' => 'منبع ویدئو',
                    'default' => 'self',
                    'options' => [
                        ['label' => 'فایل مستقیم', 'value' => 'self'],
                        ['label' => 'آپارات', 'value' => 'aparat'],
                        ['label' => 'YouTube', 'value' => 'youtube'],
                        ['label' => 'Vimeo', 'value' => 'vimeo'],
                    ],
                ],
                'video_hash' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'منبع ویدئو',
                    'label' => 'شناسه آپارات (videohash)',
                    'default' => '',
                    'condition' => ['source' => 'aparat'],
                ],
                'poster' => [
                    'type' => 'media',
                    'tab' => 'content',
                    'section' => 'منبع ویدئو',
                    'default' => '',
                ],
                'controls' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'نمایش کنترل‌ها', 'default' => true],
                'autoplay' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'پخش خودکار', 'default' => false],
                'muted' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'بی‌صدا', 'default' => false],
                'loop' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'تکرار', 'default' => false],
            ]),
            parts: ['wrapper' => '.nb-video', 'video' => '.nb-video-el'],
            supports: ['dynamic'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $source = is_scalar($settings['source'] ?? null) ? strtolower((string) $settings['source']) : 'self';
                if ($source === 'aparat') {
                    $hash = preg_replace('/[^a-zA-Z0-9_-]/', '', is_scalar($settings['video_hash'] ?? null) ? (string) $settings['video_hash'] : '') ?? '';
                    if ($hash === '') {
                        return "<div class=\"nb-video nb-aparat {$class}\" data-aparat-empty=\"true\"></div>";
                    }
                    $src = "https://www.aparat.com/video/video/embed/videohash/{$hash}/vt/frame";

                    return "<div class=\"nb-video nb-aparat {$class}\"><iframe src=\"{$src}\" title=\"ویدئوی آپارات\" loading=\"lazy\" sandbox=\"allow-scripts allow-same-origin allow-presentation\" allowfullscreen></iframe></div>";
                }

                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : ''));
                if ($source === 'youtube' || $source === 'vimeo') {
                    $parsed = parse_url(html_entity_decode($url, ENT_QUOTES | ENT_HTML5));
                    $host = is_array($parsed) && is_string($parsed['host'] ?? null) ? strtolower($parsed['host']) : '';
                    $allowed = $source === 'youtube'
                        ? ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com']
                        : ['player.vimeo.com', 'vimeo.com'];
                    if ($url === '' || ! in_array($host, $allowed, true)) {
                        return "<div class=\"nb-video nb-video-blocked {$class}\"></div>";
                    }

                    return "<div class=\"nb-video nb-embed {$class}\"><iframe src=\"{$url}\" title=\"ویدئو\" loading=\"lazy\" sandbox=\"allow-scripts allow-same-origin allow-presentation\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe></div>";
                }

                $poster = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['poster'] ?? null) ? (string) $settings['poster'] : ''));
                $posterAttr = $poster !== '' ? " poster=\"{$poster}\"" : '';
                $attrs = [];
                if (($settings['controls'] ?? true) !== false) {
                    $attrs[] = 'controls';
                }
                if (! empty($settings['autoplay'])) {
                    $attrs[] = 'autoplay';
                }
                if (! empty($settings['muted'])) {
                    $attrs[] = 'muted';
                }
                if (! empty($settings['loop'])) {
                    $attrs[] = 'loop';
                }
                $attrStr = $attrs !== [] ? ' '.implode(' ', $attrs) : '';

                return "<div class=\"nb-video {$class}\"><video class=\"nb-video-el\" preload=\"metadata\"{$attrStr}{$posterAttr}><source src=\"{$url}\"></video></div>";
            },
            elementorType: 'video',
            styles: ['.nb-video-el { inline-size: 100%; border-radius: 8px; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'icon',
            label: 'آیکون',
            category: 'basic',
            icon: 'sparkles',
            keywords: ['icon', 'symbol', 'آیکون'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'symbol' => [
                    'type' => 'icon',
                    'tab' => 'content',
                    'section' => 'آیکون',
                    'default' => '★',
                ],
                'size' => [
                    'type' => 'slider',
                    'tab' => 'style',
                    'section' => 'اندازه آیکون',
                    'default' => 28,
                    'min' => 12,
                    'max' => 128,
                    'responsive' => true,
                ],
            ]),
            parts: ['icon' => '.nb-icon'],
            supports: ['link'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $symbol = e(is_scalar($settings['symbol'] ?? null) ? (string) $settings['symbol'] : '★');

                return "<span class=\"nb-icon {$class}\" aria-hidden=\"true\">{$symbol}</span>";
            },
            elementorType: 'icon',
            styles: ['.nb-icon { display: inline-flex; align-items: center; justify-content: center; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'icon_list',
            label: 'فهرست آیکون‌دار',
            category: 'basic',
            icon: 'list',
            keywords: ['icon list', 'list', 'فهرست'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'items' => [
                    'type' => 'textarea',
                    'tab' => 'content',
                    'section' => 'آیتم‌ها',
                    'default' => "ارسال سریع\nضمانت اصالت\nپشتیبانی ۲۴ ساعته",
                ],
                'icon' => [
                    'type' => 'icon',
                    'tab' => 'content',
                    'section' => 'آیتم‌ها',
                    'default' => '✓',
                ],
            ]),
            parts: ['list' => '.nb-icon-list', 'item' => '.nb-icon-list li'],
            supports: [],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $raw = is_scalar($settings['items'] ?? null) ? (string) $settings['items'] : '';
                $icon = e(is_scalar($settings['icon'] ?? null) ? (string) $settings['icon'] : '✓');
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $lis = array_map(static fn (string $line): string => '<li><span aria-hidden="true">'.$icon.'</span> '.e($line).'</li>', $lines);

                return "<ul class=\"nb-icon-list {$class}\">".implode('', $lis).'</ul>';
            },
            elementorType: 'icon-list',
            styles: ['.nb-icon-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'embed',
            label: 'جاسازی امن (Embed)',
            category: 'media',
            icon: 'globe',
            keywords: ['embed', 'iframe', 'جاسازی'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'تنظیمات Embed',
                    'default' => '',
                ],
                'title' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'تنظیمات Embed',
                    'default' => 'Embedded content',
                ],
            ]),
            parts: ['wrapper' => '.nb-embed', 'iframe' => '.nb-embed iframe'],
            supports: [],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $rawUrl = trim(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '');
                $allowedHosts = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.aparat.com', 'codepen.io'];
                $parsed = parse_url($rawUrl);
                $host = is_array($parsed) && is_string($parsed['host'] ?? null) ? strtolower($parsed['host']) : '';
                $scheme = is_array($parsed) && is_string($parsed['scheme'] ?? null) ? strtolower($parsed['scheme']) : '';

                if ($scheme !== 'https' || ! in_array($host, $allowedHosts, true)) {
                    return "<div class=\"nb-embed nb-embed-blocked {$class}\" data-embed-blocked=\"true\"></div>";
                }

                $url = e(ContentSanitizer::sanitizeUrl($rawUrl));
                $title = e(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'Embedded content');

                return "<div class=\"nb-embed {$class}\"><iframe src=\"{$url}\" title=\"{$title}\" loading=\"lazy\" sandbox=\"allow-scripts allow-same-origin allow-presentation\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe></div>";
            },
            elementorType: null,
            styles: ['.nb-embed iframe, .nb-aparat iframe { inline-size: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 8px; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'aparat',
            label: 'ویدئوی آپارات',
            category: 'media',
            icon: 'play-circle',
            keywords: ['aparat', 'video', 'آپارات'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'video_hash' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'ویدئوی آپارات',
                    'default' => '',
                ],
                'title' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'ویدئوی آپارات',
                    'default' => 'ویدئوی آپارات',
                ],
            ]),
            parts: ['wrapper' => '.nb-aparat', 'iframe' => '.nb-aparat iframe'],
            supports: [],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $hash = preg_replace('/[^a-zA-Z0-9_-]/', '', is_scalar($settings['video_hash'] ?? null) ? (string) $settings['video_hash'] : '') ?? '';
                if ($hash === '') {
                    return "<div class=\"nb-aparat {$class}\" data-aparat-empty=\"true\"></div>";
                }
                $title = e(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'ویدئوی آپارات');
                $src = "https://www.aparat.com/video/video/embed/videohash/{$hash}/vt/frame";

                return "<div class=\"nb-aparat {$class}\"><iframe src=\"{$src}\" title=\"{$title}\" loading=\"lazy\" sandbox=\"allow-scripts allow-same-origin allow-presentation\" allowfullscreen></iframe></div>";
            },
            elementorType: null,
            styles: ['.nb-embed iframe, .nb-aparat iframe { inline-size: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 8px; }'],
        ));

        $this->registerWidget(new WidgetDefinition(
            type: 'form',
            label: 'فرم',
            category: 'basic',
            icon: 'inbox',
            keywords: ['form', 'contact', 'فرم', 'تماس'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: true,
            controls: ControlSchema::normalize([
                'slug' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'تنظیمات فرم',
                    'default' => 'contact',
                ],
            ]),
            parts: ['form' => '.nb-form'],
            supports: ['dynamic'],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $slug = preg_replace('/[^a-z0-9\-_]/', '', strtolower(is_scalar($settings['slug'] ?? null) ? (string) $settings['slug'] : 'contact')) ?? 'contact';

                return "<div class=\"nb-form {$class}\" data-form-slug=\"{$slug}\"></div>";
            },
            elementorType: null,
        ));

        ExtendedCoreBlocks::register($this);
    }
}
