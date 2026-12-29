<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class ExtendedCoreBlocks
{
    public static function register(BlockRegistry $registry): void
    {
        $registry->register(new BlockDefinition(
            type: 'image_box',
            label: 'جعبه تصویر',
            category: 'basic',
            icon: 'image',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'src' => ['type' => 'media', 'default' => ''],
                'alt' => ['type' => 'text', 'default' => ''],
                'title' => ['type' => 'text', 'default' => 'عنوان'],
                'description' => ['type' => 'textarea', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $src = e(ContentSanitizer::sanitizeUrl(is_scalar($s['src'] ?? null) ? (string) $s['src'] : ''));
                $alt = e(is_scalar($s['alt'] ?? null) ? (string) $s['alt'] : '');
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $desc = e(is_scalar($s['description'] ?? null) ? (string) $s['description'] : '');
                $img = $src !== '' ? "<img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" decoding=\"async\">" : '';

                return "<article class=\"nb-image-box {$class}\">{$img}<h3>{$title}</h3><p>{$desc}</p></article>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'icon_box',
            label: 'جعبه آیکون',
            category: 'basic',
            icon: 'box',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'icon' => ['type' => 'text', 'default' => '◆'],
                'title' => ['type' => 'text', 'default' => 'عنوان'],
                'description' => ['type' => 'textarea', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $icon = e(is_scalar($s['icon'] ?? null) ? (string) $s['icon'] : '◆');
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $desc = e(is_scalar($s['description'] ?? null) ? (string) $s['description'] : '');

                return "<article class=\"nb-icon-box {$class}\"><span class=\"nb-icon-box-icon\" aria-hidden=\"true\">{$icon}</span><h3>{$title}</h3><p>{$desc}</p></article>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'accordion',
            label: 'آکاردئون',
            category: 'basic',
            icon: 'chevrons-down',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['items' => ['type' => 'textarea', 'default' => "سوال اول|پاسخ اول\nسوال دوم|پاسخ دوم"]],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = is_scalar($s['items'] ?? null) ? (string) $s['items'] : '';
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $blocks = array_map(static function (string $line): string {
                    $parts = explode('|', $line, 2);

                    return '<details class="nb-accordion-item"><summary>'.e(trim($parts[0])).'</summary><p>'.e(trim($parts[1] ?? '')).'</p></details>';
                }, $lines);

                return "<div class=\"nb-accordion {$class}\">".implode('', $blocks).'</div>';
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'tabs',
            label: 'تب‌ها',
            category: 'basic',
            icon: 'folder-kanban',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['items' => ['type' => 'textarea', 'default' => "تب اول|محتوای تب اول\nتب دوم|محتوای تب دوم"]],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = is_scalar($s['items'] ?? null) ? (string) $s['items'] : '';
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $btns = [];
                $panels = [];
                foreach ($lines as $idx => $line) {
                    $parts = explode('|', $line, 2);
                    $selected = $idx === 0 ? 'true' : 'false';
                    $hidden = $idx === 0 ? '' : ' hidden';
                    $tabId = "{$class}-tab-{$idx}";
                    $panelId = "{$class}-panel-{$idx}";
                    $btns[] = "<button type=\"button\" role=\"tab\" id=\"{$tabId}\" aria-controls=\"{$panelId}\" aria-selected=\"{$selected}\">".e(trim($parts[0])).'</button>';
                    $panels[] = "<div role=\"tabpanel\" id=\"{$panelId}\" aria-labelledby=\"{$tabId}\"{$hidden}><p>".e(trim($parts[1] ?? '')).'</p></div>';
                }

                return "<div class=\"nb-tabs {$class}\" data-nv-tabs><div role=\"tablist\">".implode('', $btns).'</div>'.implode('', $panels).'</div>';
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'toggle',
            label: 'بخش بازشو (Toggle)',
            category: 'basic',
            icon: 'chevron-down',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'title' => ['type' => 'text', 'default' => 'عنوان'],
                'content' => ['type' => 'textarea', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $content = e(is_scalar($s['content'] ?? null) ? (string) $s['content'] : '');

                return "<details class=\"nb-toggle {$class}\"><summary>{$title}</summary><div><p>{$content}</p></div></details>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'alert',
            label: 'کادر پیام (Alert)',
            category: 'basic',
            icon: 'info',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'title' => ['type' => 'text', 'default' => 'اطلاعیه'],
                'message' => ['type' => 'textarea', 'default' => ''],
                'variant' => ['type' => 'select', 'default' => 'info'],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $variantRaw = is_scalar($s['variant'] ?? null) ? strtolower((string) $s['variant']) : 'info';
                $variant = in_array($variantRaw, ['info', 'success', 'warning', 'danger'], true) ? $variantRaw : 'info';
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $message = e(is_scalar($s['message'] ?? null) ? (string) $s['message'] : '');

                return "<div class=\"nb-alert nb-alert-{$variant} {$class}\" role=\"status\"><strong>{$title}</strong><p>{$message}</p></div>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'counter',
            label: 'شمارنده',
            category: 'basic',
            icon: 'hash',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'value' => ['type' => 'text', 'default' => '0'],
                'suffix' => ['type' => 'text', 'default' => ''],
                'label' => ['type' => 'text', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $value = e(is_scalar($s['value'] ?? null) ? (string) $s['value'] : '0');
                $suffix = e(is_scalar($s['suffix'] ?? null) ? (string) $s['suffix'] : '');
                $label = e(is_scalar($s['label'] ?? null) ? (string) $s['label'] : '');

                return "<div class=\"nb-counter {$class}\"><strong class=\"nb-counter-value\">{$value}{$suffix}</strong><span class=\"nb-counter-label\">{$label}</span></div>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'progress',
            label: 'نوار پیشرفت',
            category: 'basic',
            icon: 'bar-chart',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'title' => ['type' => 'text', 'default' => ''],
                'percent' => ['type' => 'number', 'default' => 50],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $percent = is_numeric($s['percent'] ?? null) ? max(0, min(100, (int) $s['percent'])) : 50;

                return "<div class=\"nb-progress {$class}\"><span class=\"nb-progress-title\">{$title}</span><div class=\"nb-progress-track\" role=\"progressbar\" aria-valuemin=\"0\" aria-valuemax=\"100\" aria-valuenow=\"{$percent}\"><div class=\"nb-progress-fill\" style=\"inline-size:{$percent}%\"></div></div></div>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'testimonial',
            label: 'نظر مشتری',
            category: 'basic',
            icon: 'quote',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'quote' => ['type' => 'textarea', 'default' => ''],
                'author' => ['type' => 'text', 'default' => ''],
                'role' => ['type' => 'text', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $quote = e(is_scalar($s['quote'] ?? null) ? (string) $s['quote'] : '');
                $author = e(is_scalar($s['author'] ?? null) ? (string) $s['author'] : '');
                $role = e(is_scalar($s['role'] ?? null) ? (string) $s['role'] : '');
                $roleHtml = $role !== '' ? " <span class=\"nb-testimonial-role\">({$role})</span>" : '';

                return "<blockquote class=\"nb-testimonial {$class}\"><p>{$quote}</p><footer>{$author}{$roleHtml}</footer></blockquote>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'social_icons',
            label: 'آیکون‌های شبکه‌های اجتماعی',
            category: 'basic',
            icon: 'share-2',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['items' => ['type' => 'textarea', 'default' => '']],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = is_scalar($s['items'] ?? null) ? (string) $s['items'] : '';
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $links = [];
                foreach ($lines as $line) {
                    $parts = explode('|', $line, 2);
                    $label = e(trim($parts[0]));
                    $url = ContentSanitizer::sanitizeUrl(trim($parts[1] ?? '#'));
                    $links[] = '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">'.$label.'</a>';
                }

                return "<nav class=\"nb-social-icons {$class}\" aria-label=\"شبکه‌های اجتماعی\">".implode('', $links).'</nav>';
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'star_rating',
            label: 'امتیاز ستاره‌ای',
            category: 'basic',
            icon: 'star',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'rating' => ['type' => 'number', 'default' => 5],
                'max' => ['type' => 'number', 'default' => 5],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $max = is_numeric($s['max'] ?? null) ? max(1, min(10, (int) $s['max'])) : 5;
                $rating = is_numeric($s['rating'] ?? null) ? max(0.0, min((float) $max, (float) $s['rating'])) : (float) $max;
                $filled = (int) round($rating);
                $stars = str_repeat('★', $filled).str_repeat('☆', max(0, $max - $filled));

                return "<div class=\"nb-star-rating {$class}\" aria-label=\"امتیاز {$rating} از {$max}\"><span aria-hidden=\"true\">{$stars}</span></div>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'gallery',
            label: 'گالری تصاویر',
            category: 'media',
            icon: 'images',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'images' => ['type' => 'textarea', 'default' => ''],
                'columns' => ['type' => 'number', 'default' => 3],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $cols = is_numeric($s['columns'] ?? null) ? max(1, min(6, (int) $s['columns'])) : 3;
                $raw = is_scalar($s['images'] ?? null) ? (string) $s['images'] : '';
                $urls = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $u): bool => $u !== ''));
                $imgs = [];
                foreach ($urls as $u) {
                    $safe = ContentSanitizer::sanitizeUrl($u);
                    if ($safe !== '' && $safe !== '#') {
                        $imgs[] = '<img src="'.e($safe).'" alt="" loading="lazy" decoding="async">';
                    }
                }

                return "<div class=\"nb-gallery nb-cols-{$cols} {$class}\">".implode('', $imgs).'</div>';
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'map',
            label: 'نقشه',
            category: 'media',
            icon: 'map-pin',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'address' => ['type' => 'text', 'default' => ''],
                'lat' => ['type' => 'text', 'default' => '35.6892'],
                'lng' => ['type' => 'text', 'default' => '51.3890'],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $address = e(is_scalar($s['address'] ?? null) ? (string) $s['address'] : '');
                $lat = rawurlencode(is_scalar($s['lat'] ?? null) ? (string) $s['lat'] : '35.6892');
                $lng = rawurlencode(is_scalar($s['lng'] ?? null) ? (string) $s['lng'] : '51.3890');
                $osm = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=15/{$lat}/{$lng}";

                return "<div class=\"nb-map {$class}\"><strong>موقعیت:</strong> {$address} <a href=\"{$osm}\" target=\"_blank\" rel=\"noopener noreferrer\">مشاهده روی نقشه</a></div>";
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'trust_badges',
            label: 'نمادهای اعتماد',
            category: 'basic',
            icon: 'shield-check',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: [
                'enamad_url' => ['type' => 'url', 'default' => ''],
                'samandehi_url' => ['type' => 'url', 'default' => ''],
            ],
            renderer: static function (array $s, string $c, string $class): string {
                $links = [];
                $enamad = ContentSanitizer::sanitizeUrl(is_scalar($s['enamad_url'] ?? null) ? (string) $s['enamad_url'] : '');
                if ($enamad !== '' && $enamad !== '#') {
                    $links[] = '<a class="nb-trust-badge" href="'.e($enamad).'" target="_blank" rel="noopener noreferrer">اینماد</a>';
                }
                $samandehi = ContentSanitizer::sanitizeUrl(is_scalar($s['samandehi_url'] ?? null) ? (string) $s['samandehi_url'] : '');
                if ($samandehi !== '' && $samandehi !== '#') {
                    $links[] = '<a class="nb-trust-badge" href="'.e($samandehi).'" target="_blank" rel="noopener noreferrer">ساماندهی</a>';
                }

                return "<div class=\"nb-trust-badges {$class}\">".implode('', $links).'</div>';
            },
        ));

        $registry->register(new BlockDefinition(
            type: 'menu_anchor',
            label: 'لنگر منو (Anchor)',
            category: 'layout',
            icon: 'anchor',
            schemaVersion: 1,
            isDynamic: false,
            settingsSchema: ['anchor_id' => ['type' => 'text', 'default' => 'section-anchor']],
            renderer: static function (array $s, string $c, string $class): string {
                $id = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', is_scalar($s['anchor_id'] ?? null) ? (string) $s['anchor_id'] : '');

                return $id !== '' ? "<div id=\"{$id}\" class=\"nb-menu-anchor {$class}\"></div>" : '';
            },
        ));
    }
}
