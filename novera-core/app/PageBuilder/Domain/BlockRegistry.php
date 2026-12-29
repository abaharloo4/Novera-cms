<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class BlockRegistry
{
    /** @var array<string, BlockDefinition> */
    private array $blocks = [];

    public function __construct()
    {
        $this->registerCoreBlocks();
    }

    public function register(BlockDefinition $definition): void
    {
        $this->blocks[$definition->type] = $definition;
    }

    public function get(string $type): ?BlockDefinition
    {
        return $this->blocks[$type] ?? null;
    }

    /**
     * @return array<string, BlockDefinition>
     */
    public function all(): array
    {
        return $this->blocks;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toEditorMetadata(): array
    {
        $items = [];
        foreach ($this->blocks as $block) {
            $items[] = [
                'type' => $block->type,
                'label' => $block->label,
                'category' => $block->category,
                'icon' => $block->icon,
                'schema_version' => $block->schemaVersion,
                'is_dynamic' => $block->isDynamic,
                'settings_schema' => $block->settingsSchema,
            ];
        }

        return $items;
    }

    private function registerCoreBlocks(): void
    {
        $this->register(new BlockDefinition(
            type: 'section',
            label: 'بخش (Section)',
            category: 'layout',
            icon: 'layout-section',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'tag' => [
                    'type' => 'select',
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
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $allowed = ['section', 'header', 'main', 'footer', 'article', 'div'];
                $rawTag = is_scalar($settings['tag'] ?? null) ? strtolower((string) $settings['tag']) : 'section';
                $tag = in_array($rawTag, $allowed, true) ? $rawTag : 'section';

                return sprintf('<%s class="nb-section %s">%s</%s>', $tag, $class, $childrenHtml, $tag);
            },
        ));

        $this->register(new BlockDefinition(
            type: 'container',
            label: 'کانتینر (Grid/Flex)',
            category: 'layout',
            icon: 'layout-grid',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'layout' => [
                    'type' => 'choose',
                    'section' => 'چیدمان',
                    'default' => 'flex',
                    'options' => [
                        ['label' => 'Flex', 'value' => 'flex'],
                        ['label' => 'Grid', 'value' => 'grid'],
                    ],
                ],
                'columns' => ['type' => 'responsive_number', 'section' => 'چیدمان', 'default' => 1, 'condition' => ['layout' => 'grid']],
                'gap' => ['type' => 'slider', 'section' => 'چیدمان', 'default' => 24, 'min' => 0, 'max' => 96],
            ],
            renderer: static fn (array $settings, string $childrenHtml, string $class): string => sprintf(
                '<div class="nb-container %s">%s</div>',
                $class,
                $childrenHtml,
            ),
        ));

        $this->register(new BlockDefinition(
            type: 'heading',
            label: 'تیتر',
            category: 'basic',
            icon: 'heading',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'text' => ['type' => 'text', 'section' => 'محتوای تیتر', 'default' => 'عنوان جدید'],
                'level' => [
                    'type' => 'select',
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
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $level = is_numeric($settings['level'] ?? null) ? max(1, min(6, (int) $settings['level'])) : 2;
                $text = e(is_scalar($settings['text'] ?? null) ? (string) $settings['text'] : '');

                return "<h{$level} class=\"nb-heading {$class}\">{$text}</h{$level}>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'rich_text',
            label: 'متن غنی',
            category: 'basic',
            icon: 'align-right',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['html' => ['type' => 'richtext', 'default' => '<p></p>']],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $html = ContentSanitizer::sanitizeHtml(is_scalar($settings['html'] ?? null) ? (string) $settings['html'] : '');

                return "<div class=\"nb-richtext {$class}\">{$html}</div>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'image',
            label: 'تصویر',
            category: 'basic',
            icon: 'image',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'src' => ['type' => 'media', 'default' => ''],
                'alt' => ['type' => 'text', 'default' => ''],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $src = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['src'] ?? null) ? (string) $settings['src'] : ''));
                $alt = e(is_scalar($settings['alt'] ?? null) ? (string) $settings['alt'] : '');

                return "<figure class=\"nb-image {$class}\"><img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" decoding=\"async\"></figure>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'button',
            label: 'دکمه',
            category: 'basic',
            icon: 'mouse-pointer',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'label' => ['type' => 'text', 'section' => 'محتوای دکمه', 'default' => 'کلیک کنید'],
                'url' => ['type' => 'url', 'section' => 'محتوای دکمه', 'default' => '#'],
                'target' => [
                    'type' => 'select',
                    'section' => 'لینک و رفتار',
                    'default' => '_self',
                    'options' => [
                        ['label' => 'همان صفحه', 'value' => '_self'],
                        ['label' => 'تب جدید', 'value' => '_blank'],
                    ],
                ],
                'variant' => [
                    'type' => 'choose',
                    'section' => 'محتوای دکمه',
                    'default' => 'primary',
                    'options' => [
                        ['label' => 'اصلی', 'value' => 'primary'],
                        ['label' => 'ثانویه', 'value' => 'secondary'],
                        ['label' => 'حاشیه‌دار', 'value' => 'outline'],
                        ['label' => 'ساده', 'value' => 'ghost'],
                    ],
                ],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $label = e(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : '');
                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '#'));
                $rel = ($settings['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';
                $variantRaw = is_scalar($settings['variant'] ?? null) ? strtolower((string) $settings['variant']) : 'primary';
                $variant = in_array($variantRaw, ['primary', 'secondary', 'outline', 'ghost'], true) ? $variantRaw : 'primary';

                return "<a href=\"{$url}\" class=\"nb-button nb-button-{$variant} {$class}\"{$rel}>{$label}</a>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'divider',
            label: 'جداکننده',
            category: 'basic',
            icon: 'minus',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [],
            renderer: static fn (array $settings, string $childrenHtml, string $class): string => "<hr class=\"nb-divider {$class}\">",
        ));

        $this->register(new BlockDefinition(
            type: 'spacer',
            label: 'فاصله‌گذار',
            category: 'basic',
            icon: 'move-vertical',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['height' => ['type' => 'number', 'default' => 32]],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                return "<div class=\"nb-spacer {$class}\" aria-hidden=\"true\"></div>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'safe_html',
            label: 'HTML امن',
            category: 'basic',
            icon: 'code',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['html' => ['type' => 'textarea', 'default' => '']],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $html = ContentSanitizer::sanitizeHtml(is_scalar($settings['html'] ?? null) ? (string) $settings['html'] : '');

                return "<div class=\"nb-html {$class}\">{$html}</div>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'video',
            label: 'ویدئو',
            category: 'media',
            icon: 'video',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'url' => ['type' => 'url', 'default' => ''],
                'poster' => ['type' => 'media', 'default' => ''],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : ''));
                $poster = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['poster'] ?? null) ? (string) $settings['poster'] : ''));
                $posterAttr = $poster !== '' ? " poster=\"{$poster}\"" : '';

                return "<div class=\"nb-video {$class}\"><video class=\"nb-video-el\" controls preload=\"metadata\"{$posterAttr}><source src=\"{$url}\"></video></div>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'icon',
            label: 'آیکون',
            category: 'basic',
            icon: 'sparkles',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'symbol' => ['type' => 'text', 'default' => '★'],
                'size' => ['type' => 'number', 'default' => 28],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $symbol = e(is_scalar($settings['symbol'] ?? null) ? (string) $settings['symbol'] : '★');

                return "<span class=\"nb-icon {$class}\" aria-hidden=\"true\">{$symbol}</span>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'icon_list',
            label: 'فهرست آیکون‌دار',
            category: 'basic',
            icon: 'list',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'items' => ['type' => 'textarea', 'default' => "ارسال سریع\nضمانت اصالت\nپشتیبانی ۲۴ ساعته"],
                'icon' => ['type' => 'text', 'default' => '✓'],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $raw = is_scalar($settings['items'] ?? null) ? (string) $settings['items'] : '';
                $icon = e(is_scalar($settings['icon'] ?? null) ? (string) $settings['icon'] : '✓');
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $lis = array_map(static fn (string $line): string => '<li><span aria-hidden="true">'.$icon.'</span> '.e($line).'</li>', $lines);

                return "<ul class=\"nb-icon-list {$class}\">".implode('', $lis).'</ul>';
            },
        ));

        $this->register(new BlockDefinition(
            type: 'embed',
            label: 'جاسازی امن (Embed)',
            category: 'media',
            icon: 'globe',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'url' => ['type' => 'url', 'default' => ''],
                'title' => ['type' => 'text', 'default' => 'Embedded content'],
            ],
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
        ));

        $this->register(new BlockDefinition(
            type: 'aparat',
            label: 'ویدئوی آپارات',
            category: 'media',
            icon: 'play-circle',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'video_hash' => ['type' => 'text', 'default' => ''],
                'title' => ['type' => 'text', 'default' => 'ویدئوی آپارات'],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $hash = preg_replace('/[^a-zA-Z0-9_-]/', '', is_scalar($settings['video_hash'] ?? null) ? (string) $settings['video_hash'] : '') ?? '';
                if ($hash === '') {
                    return "<div class=\"nb-aparat {$class}\" data-aparat-empty=\"true\"></div>";
                }
                $title = e(is_scalar($settings['title'] ?? null) ? (string) $settings['title'] : 'ویدئوی آپارات');
                $src = "https://www.aparat.com/video/video/embed/videohash/{$hash}/vt/frame";

                return "<div class=\"nb-aparat {$class}\"><iframe src=\"{$src}\" title=\"{$title}\" loading=\"lazy\" sandbox=\"allow-scripts allow-same-origin allow-presentation\" allowfullscreen></iframe></div>";
            },
        ));

        $this->register(new BlockDefinition(
            type: 'form',
            label: 'فرم',
            category: 'basic',
            icon: 'inbox',
            schemaVersion: 1,
            isDynamic: true,
            settingsSchema: [
                'slug' => ['type' => 'text', 'default' => 'contact'],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $slug = preg_replace('/[^a-z0-9\-_]/', '', strtolower(is_scalar($settings['slug'] ?? null) ? (string) $settings['slug'] : 'contact')) ?? 'contact';

                return "<div class=\"nb-form {$class}\" data-form-slug=\"{$slug}\"></div>";
            },
        ));

        ExtendedCoreBlocks::register($this);
    }
}
