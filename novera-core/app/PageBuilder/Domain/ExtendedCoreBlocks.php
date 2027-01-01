<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class ExtendedCoreBlocks
{
    public static function register(BlockRegistry $registry): void
    {
        $registry->registerWidget(new WidgetDefinition(
            type: 'image_box',
            label: 'جعبه تصویر',
            category: 'basic',
            icon: 'image',
            keywords: ['image box', 'card', 'جعبه تصویر'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'src' => ['type' => 'media', 'tab' => 'content', 'section' => 'تصویر', 'default' => '', 'dynamic' => true],
                'alt' => ['type' => 'text', 'tab' => 'content', 'section' => 'تصویر', 'default' => ''],
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => 'عنوان', 'dynamic' => true],
                'description' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'default' => '', 'dynamic' => true],
            ]),
            parts: ['wrapper' => '.nb-image-box', 'image' => '.nb-image-box img', 'title' => '.nb-image-box h3', 'description' => '.nb-image-box p'],
            supports: ['dynamic', 'link'],
            renderer: static function (array $s, string $c, string $class): string {
                $src = e(ContentSanitizer::sanitizeUrl(is_scalar($s['src'] ?? null) ? (string) $s['src'] : ''));
                $alt = e(is_scalar($s['alt'] ?? null) ? (string) $s['alt'] : '');
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $desc = e(is_scalar($s['description'] ?? null) ? (string) $s['description'] : '');
                $img = $src !== '' ? "<img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" decoding=\"async\">" : '';

                return "<article class=\"nb-image-box {$class}\">{$img}<h3>{$title}</h3><p>{$desc}</p></article>";
            },
            elementorType: 'image-box',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'icon_box',
            label: 'جعبه آیکون',
            category: 'basic',
            icon: 'box',
            keywords: ['icon box', 'feature', 'جعبه آیکون'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'icon' => ['type' => 'icon', 'tab' => 'content', 'section' => 'محتوا', 'default' => '◆'],
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => 'عنوان', 'dynamic' => true],
                'description' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'default' => '', 'dynamic' => true],
            ]),
            parts: ['wrapper' => '.nb-icon-box', 'icon' => '.nb-icon-box-icon', 'title' => '.nb-icon-box h3', 'description' => '.nb-icon-box p'],
            supports: ['dynamic', 'link'],
            renderer: static function (array $s, string $c, string $class): string {
                $icon = e(is_scalar($s['icon'] ?? null) ? (string) $s['icon'] : '◆');
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $desc = e(is_scalar($s['description'] ?? null) ? (string) $s['description'] : '');

                return "<article class=\"nb-icon-box {$class}\"><span class=\"nb-icon-box-icon\" aria-hidden=\"true\">{$icon}</span><h3>{$title}</h3><p>{$desc}</p></article>";
            },
            elementorType: 'icon-box',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'accordion',
            label: 'آکاردئون',
            category: 'basic',
            icon: 'chevrons-down',
            keywords: ['accordion', 'faq', 'آکاردئون'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'آیتم‌ها', 'default' => "سوال اول|پاسخ اول\nسوال دوم|پاسخ دوم"],
                'open_first' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'تنظیمات', 'label' => 'باز بودن مورد اول', 'default' => false],
                'faq_schema' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'سئو', 'label' => 'ساختار FAQ Schema', 'default' => false],
            ]),
            parts: ['wrapper' => '.nb-accordion', 'item' => '.nb-accordion-item'],
            supports: ['children'],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = is_scalar($s['items'] ?? null) ? (string) $s['items'] : '';
                $openFirst = ! empty($s['open_first']);
                $faqSchema = ! empty($s['faq_schema']);
                $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn (string $l): bool => $l !== ''));
                $blocks = [];
                foreach ($lines as $idx => $line) {
                    $parts = explode('|', $line, 2);
                    $openAttr = $openFirst && $idx === 0 ? ' open' : '';
                    $itemScope = $faqSchema ? ' itemscope itemprop="mainEntity" itemtype="https://schema.org/Question"' : '';
                    $qProp = $faqSchema ? ' itemprop="name"' : '';
                    $aWrapOpen = $faqSchema ? '<div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer"><p itemprop="text">' : '<p>';
                    $aWrapClose = $faqSchema ? '</p></div>' : '</p>';
                    $blocks[] = "<details class=\"nb-accordion-item\"{$openAttr}{$itemScope}><summary{$qProp}>".e(trim($parts[0]))."</summary>{$aWrapOpen}".e(trim($parts[1] ?? ''))."{$aWrapClose}</details>";
                }
                $rootScope = $faqSchema ? ' itemscope itemtype="https://schema.org/FAQPage"' : '';

                return "<div class=\"nb-accordion {$class}\"{$rootScope}>".implode('', $blocks).'</div>';
            },
            elementorType: 'accordion',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'tabs',
            label: 'تب‌ها',
            category: 'basic',
            icon: 'folder-kanban',
            keywords: ['tabs', 'تب'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'تب‌ها', 'default' => "تب اول|محتوای تب اول\nتب دوم|محتوای تب دوم"],
            ]),
            parts: ['wrapper' => '.nb-tabs', 'tablist' => '[role="tablist"]', 'panel' => '[role="tabpanel"]'],
            supports: ['children'],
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
            elementorType: 'tabs',
            script: 'resources/js/tabs.js',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'toggle',
            label: 'بخش بازشو (Toggle)',
            category: 'basic',
            icon: 'chevron-down',
            keywords: ['toggle', 'بازشو'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => 'عنوان'],
                'content' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
            ]),
            parts: ['wrapper' => '.nb-toggle'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $content = e(is_scalar($s['content'] ?? null) ? (string) $s['content'] : '');

                return "<details class=\"nb-toggle {$class}\"><summary>{$title}</summary><div><p>{$content}</p></div></details>";
            },
            elementorType: 'toggle',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'alert',
            label: 'کادر پیام (Alert)',
            category: 'basic',
            icon: 'info',
            keywords: ['alert', 'notice', 'پیام', 'اطلاعیه'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => 'اطلاعیه'],
                'message' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
                'variant' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'ظاهر پیام',
                    'default' => 'info',
                    'options' => [
                        ['label' => 'اطلاع (Info)', 'value' => 'info'],
                        ['label' => 'موفق (Success)', 'value' => 'success'],
                        ['label' => 'هشدار (Warning)', 'value' => 'warning'],
                        ['label' => 'خطر (Danger)', 'value' => 'danger'],
                    ],
                ],
            ]),
            parts: ['wrapper' => '.nb-alert', 'title' => '.nb-alert strong', 'message' => '.nb-alert p'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $variantRaw = is_scalar($s['variant'] ?? null) ? strtolower((string) $s['variant']) : 'info';
                $variant = in_array($variantRaw, ['info', 'success', 'warning', 'danger'], true) ? $variantRaw : 'info';
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $message = e(is_scalar($s['message'] ?? null) ? (string) $s['message'] : '');

                return "<div class=\"nb-alert nb-alert-{$variant} {$class}\" role=\"status\"><strong>{$title}</strong><p>{$message}</p></div>";
            },
            elementorType: 'alert',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'counter',
            label: 'شمارنده',
            category: 'basic',
            icon: 'hash',
            keywords: ['counter', 'number', 'شمارنده'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'value' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => '0', 'dynamic' => true],
                'suffix' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
                'label' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
            ]),
            parts: ['wrapper' => '.nb-counter', 'value' => '.nb-counter-value', 'label' => '.nb-counter-label'],
            supports: ['dynamic'],
            renderer: static function (array $s, string $c, string $class): string {
                $value = e(is_scalar($s['value'] ?? null) ? (string) $s['value'] : '0');
                $suffix = e(is_scalar($s['suffix'] ?? null) ? (string) $s['suffix'] : '');
                $label = e(is_scalar($s['label'] ?? null) ? (string) $s['label'] : '');

                return "<div class=\"nb-counter {$class}\"><strong class=\"nb-counter-value\">{$value}{$suffix}</strong><span class=\"nb-counter-label\">{$label}</span></div>";
            },
            elementorType: 'counter',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'progress',
            label: 'نوار پیشرفت',
            category: 'basic',
            icon: 'bar-chart',
            keywords: ['progress', 'bar', 'پیشرفت'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
                'percent' => ['type' => 'slider', 'tab' => 'content', 'section' => 'محتوا', 'default' => 50, 'min' => 0, 'max' => 100],
            ]),
            parts: ['wrapper' => '.nb-progress', 'title' => '.nb-progress-title', 'track' => '.nb-progress-track', 'fill' => '.nb-progress-fill'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $percent = is_numeric($s['percent'] ?? null) ? max(0, min(100, (int) $s['percent'])) : 50;

                return "<div class=\"nb-progress {$class}\"><span class=\"nb-progress-title\">{$title}</span><div class=\"nb-progress-track\" role=\"progressbar\" aria-valuemin=\"0\" aria-valuemax=\"100\" aria-valuenow=\"{$percent}\"><div class=\"nb-progress-fill\"></div></div></div>";
            },
            elementorType: 'progress',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'testimonial',
            label: 'نظر مشتری',
            category: 'basic',
            icon: 'quote',
            keywords: ['testimonial', 'quote', 'نظر'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'quote' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'محتوا', 'default' => ''],
                'author' => ['type' => 'text', 'tab' => 'content', 'section' => 'نویسنده', 'default' => ''],
                'role' => ['type' => 'text', 'tab' => 'content', 'section' => 'نویسنده', 'default' => ''],
            ]),
            parts: ['wrapper' => '.nb-testimonial', 'quote' => '.nb-testimonial p', 'author' => '.nb-testimonial footer'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $quote = e(is_scalar($s['quote'] ?? null) ? (string) $s['quote'] : '');
                $author = e(is_scalar($s['author'] ?? null) ? (string) $s['author'] : '');
                $role = e(is_scalar($s['role'] ?? null) ? (string) $s['role'] : '');
                $roleHtml = $role !== '' ? " <span class=\"nb-testimonial-role\">({$role})</span>" : '';

                return "<blockquote class=\"nb-testimonial {$class}\"><p>{$quote}</p><footer>{$author}{$roleHtml}</footer></blockquote>";
            },
            elementorType: 'testimonial',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'social_icons',
            label: 'آیکون‌های شبکه‌های اجتماعی',
            category: 'basic',
            icon: 'share-2',
            keywords: ['social', 'icons', 'اجتماعی'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'items' => ['type' => 'textarea', 'tab' => 'content', 'section' => 'شبکه‌ها', 'default' => ''],
            ]),
            parts: ['wrapper' => '.nb-social-icons', 'link' => '.nb-social-icons a'],
            supports: [],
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
            elementorType: 'social-icons',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'star_rating',
            label: 'امتیاز ستاره‌ای',
            category: 'basic',
            icon: 'star',
            keywords: ['rating', 'stars', 'امتیاز'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'امتیاز', 'label' => 'عنوان (اختیاری)', 'default' => ''],
                'rating' => ['type' => 'number', 'tab' => 'content', 'section' => 'امتیاز', 'default' => 5, 'min' => 0, 'max' => 10, 'step' => 0.5],
                'max' => ['type' => 'number', 'tab' => 'content', 'section' => 'امتیاز', 'default' => 5, 'min' => 1, 'max' => 10],
            ]),
            parts: ['wrapper' => '.nb-star-rating'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $max = is_numeric($s['max'] ?? null) ? max(1, min(10, (int) $s['max'])) : 5;
                $rating = is_numeric($s['rating'] ?? null) ? max(0.0, min((float) $max, (float) $s['rating'])) : (float) $max;
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                $filled = (int) round($rating);
                $stars = str_repeat('★', $filled).str_repeat('☆', max(0, $max - $filled));
                $titleHtml = $title !== '' ? "<span class=\"nb-star-rating-title\">{$title}</span> " : '';

                return "<div class=\"nb-star-rating {$class}\" itemscope itemtype=\"https://schema.org/Rating\" aria-label=\"امتیاز {$rating} از {$max}\"><meta itemprop=\"ratingValue\" content=\"{$rating}\"><meta itemprop=\"bestRating\" content=\"{$max}\">{$titleHtml}<span aria-hidden=\"true\">{$stars}</span></div>";
            },
            elementorType: 'star-rating',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'gallery',
            label: 'گالری تصاویر',
            category: 'media',
            icon: 'images',
            keywords: ['gallery', 'images', 'گالری'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'images' => ['type' => 'gallery', 'tab' => 'content', 'section' => 'تصاویر', 'default' => ''],
                'columns' => ['type' => 'number', 'tab' => 'content', 'section' => 'چیدمان', 'default' => 3, 'min' => 1, 'max' => 6, 'responsive' => true],
            ]),
            parts: ['wrapper' => '.nb-gallery', 'image' => '.nb-gallery img'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $cols = is_numeric($s['columns'] ?? null) ? max(1, min(6, (int) $s['columns'])) : 3;
                $raw = $s['images'] ?? '';
                if (is_array($raw)) {
                    $urls = array_values(array_filter(array_map(static fn (mixed $u): string => is_scalar($u) ? trim((string) $u) : '', $raw), static fn (string $u): bool => $u !== ''));
                } else {
                    $str = is_scalar($raw) ? (string) $raw : '';
                    $urls = array_values(array_filter(array_map('trim', explode("\n", $str)), static fn (string $u): bool => $u !== ''));
                }
                $imgs = [];
                foreach ($urls as $u) {
                    $safe = ContentSanitizer::sanitizeUrl($u);
                    if ($safe !== '' && $safe !== '#') {
                        $imgs[] = '<img src="'.e($safe).'" alt="" loading="lazy" decoding="async">';
                    }
                }

                return "<div class=\"nb-gallery nb-cols-{$cols} {$class}\">".implode('', $imgs).'</div>';
            },
            elementorType: 'image-gallery',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'map',
            label: 'نقشه',
            category: 'media',
            icon: 'map-pin',
            keywords: ['map', 'location', 'نقشه'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'address' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'default' => ''],
                'lat' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'default' => '35.6892'],
                'lng' => ['type' => 'text', 'tab' => 'content', 'section' => 'موقعیت', 'default' => '51.3890'],
                'zoom' => ['type' => 'slider', 'tab' => 'content', 'section' => 'نمایش', 'label' => 'بزرگ‌نمایی', 'default' => 15, 'min' => 1, 'max' => 20],
                'height' => ['type' => 'number', 'tab' => 'content', 'section' => 'نمایش', 'label' => 'ارتفاع (px)', 'default' => 0, 'min' => 0, 'max' => 1200],
                'provider' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'نمایش',
                    'label' => 'سرویس نقشه',
                    'default' => 'osm',
                    'options' => [
                        ['label' => 'OpenStreetMap', 'value' => 'osm'],
                        ['label' => 'نشان (Neshan)', 'value' => 'neshan'],
                        ['label' => 'Google Maps', 'value' => 'google'],
                    ],
                ],
            ]),
            parts: ['wrapper' => '.nb-map'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $address = e(is_scalar($s['address'] ?? null) ? (string) $s['address'] : '');
                $lat = rawurlencode(is_scalar($s['lat'] ?? null) ? (string) $s['lat'] : '35.6892');
                $lng = rawurlencode(is_scalar($s['lng'] ?? null) ? (string) $s['lng'] : '51.3890');
                $zoom = is_numeric($s['zoom'] ?? null) ? max(1, min(20, (int) $s['zoom'])) : 15;
                $provider = is_scalar($s['provider'] ?? null) ? strtolower((string) $s['provider']) : 'osm';
                $mapUrl = match ($provider) {
                    'neshan' => "https://neshan.org/maps/@{$lat},{$lng},{$zoom}z",
                    'google' => "https://www.google.com/maps/@{$lat},{$lng},{$zoom}z",
                    default => "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map={$zoom}/{$lat}/{$lng}",
                };

                return "<div class=\"nb-map {$class}\" data-map-provider=\"{$provider}\"><strong>موقعیت:</strong> {$address} <a href=\"{$mapUrl}\" target=\"_blank\" rel=\"noopener noreferrer\">مشاهده روی نقشه</a></div>";
            },
            elementorType: 'google_maps',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'trust_badges',
            label: 'نمادهای اعتماد',
            category: 'basic',
            icon: 'shield-check',
            keywords: ['trust', 'enamad', 'اینماد', 'ساماندهی'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'enamad_url' => ['type' => 'url', 'tab' => 'content', 'section' => 'لینک‌ها', 'default' => ''],
                'samandehi_url' => ['type' => 'url', 'tab' => 'content', 'section' => 'لینک‌ها', 'default' => ''],
            ]),
            parts: ['wrapper' => '.nb-trust-badges', 'badge' => '.nb-trust-badge'],
            supports: [],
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
            elementorType: null,
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'menu_anchor',
            label: 'لنگر منو (Anchor)',
            category: 'layout',
            icon: 'anchor',
            keywords: ['anchor', 'menu', 'لنگر'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'anchor_id' => ['type' => 'text', 'tab' => 'content', 'section' => 'تنظیمات', 'default' => 'section-anchor'],
            ]),
            parts: ['wrapper' => '.nb-menu-anchor'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $id = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', is_scalar($s['anchor_id'] ?? null) ? (string) $s['anchor_id'] : '');

                return $id !== '' ? "<div id=\"{$id}\" class=\"nb-menu-anchor {$class}\"></div>" : '';
            },
            elementorType: 'menu-anchor',
        ));

        FreeExtraWidgets::register($registry);
    }
}
