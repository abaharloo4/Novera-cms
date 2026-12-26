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
            settingsSchema: ['tag' => ['type' => 'select', 'default' => 'section']],
            renderer: static fn (array $settings, string $childrenHtml, string $class): string => sprintf(
                '<section class="nb-section %s">%s</section>',
                $class,
                $childrenHtml,
            ),
        ));

        $this->register(new BlockDefinition(
            type: 'container',
            label: 'کانتینر (Grid/Flex)',
            category: 'layout',
            icon: 'layout-grid',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'layout' => ['type' => 'select', 'default' => 'flex'],
                'columns' => ['type' => 'responsive_number', 'default' => 1],
                'gap' => ['type' => 'number', 'default' => 24],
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
                'text' => ['type' => 'text', 'default' => 'عنوان جدید'],
                'level' => ['type' => 'number', 'default' => 2],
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
                'label' => ['type' => 'text', 'default' => 'کلیک کنید'],
                'url' => ['type' => 'url', 'default' => '#'],
                'target' => ['type' => 'select', 'default' => '_self'],
            ],
            renderer: static function (array $settings, string $childrenHtml, string $class): string {
                $label = e(is_scalar($settings['label'] ?? null) ? (string) $settings['label'] : '');
                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($settings['url'] ?? null) ? (string) $settings['url'] : '#'));
                $rel = ($settings['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

                return "<a href=\"{$url}\" class=\"nb-button {$class}\"{$rel}>{$label}</a>";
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
                $height = is_numeric($settings['height'] ?? null) ? max(0, (int) $settings['height']) : 32;

                return "<div class=\"nb-spacer {$class}\" style=\"block-size:{$height}px\" aria-hidden=\"true\"></div>";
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

                return "<div class=\"nb-video {$class}\"><video controls preload=\"metadata\"{$posterAttr} style=\"width:100%;border-radius:8px;\"><source src=\"{$url}\"></video></div>";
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
                $size = is_numeric($settings['size'] ?? null) ? max(12, min(128, (int) $settings['size'])) : 28;

                return "<span class=\"nb-icon {$class}\" style=\"font-size:{$size}px;display:inline-flex;align-items:center;justify-content:center;\" aria-hidden=\"true\">{$symbol}</span>";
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

                return "<ul class=\"nb-icon-list {$class}\" style=\"list-style:none;padding:0;margin:0;display:grid;gap:8px;\">".implode('', $lis).'</ul>';
            },
        ));
    }
}
