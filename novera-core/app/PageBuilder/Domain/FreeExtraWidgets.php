<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class FreeExtraWidgets
{
    public static function register(BlockRegistry $registry): void
    {
        $registry->registerWidget(new WidgetDefinition(
            type: 'grid',
            label: 'شبکه (Grid Container)',
            category: 'layout',
            icon: 'grid-3x3',
            keywords: ['grid', 'columns', 'شبکه', 'گرید'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'columns' => [
                    'type' => 'responsive_number',
                    'tab' => 'content',
                    'section' => 'ساختار شبکه',
                    'label' => 'تعداد ستون',
                    'default' => 3,
                    'min' => 1,
                    'max' => 12,
                    'responsive' => true,
                ],
                'rows' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'ساختار شبکه',
                    'label' => 'تعداد ردیف (اختیاری)',
                    'default' => 0,
                    'min' => 0,
                    'max' => 12,
                ],
                'auto_flow' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'ساختار شبکه',
                    'label' => 'جریان خودکار',
                    'default' => 'row',
                    'options' => [
                        ['label' => 'ردیفی (Row)', 'value' => 'row'],
                        ['label' => 'ستونی (Column)', 'value' => 'column'],
                        ['label' => 'فشرده (Dense)', 'value' => 'row dense'],
                    ],
                ],
                'gap' => [
                    'type' => 'slider',
                    'tab' => 'content',
                    'section' => 'ساختار شبکه',
                    'label' => 'فاصله (Gap)',
                    'default' => 24,
                    'min' => 0,
                    'max' => 96,
                    'responsive' => true,
                ],
                'justify_items' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'تراز آیتم‌ها',
                    'label' => 'تراز افقی',
                    'default' => 'stretch',
                    'options' => [
                        ['label' => 'کشیده', 'value' => 'stretch'],
                        ['label' => 'ابتدا', 'value' => 'start'],
                        ['label' => 'وسط', 'value' => 'center'],
                        ['label' => 'انتها', 'value' => 'end'],
                    ],
                ],
                'align_items' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'تراز آیتم‌ها',
                    'label' => 'تراز عمودی',
                    'default' => 'stretch',
                    'options' => [
                        ['label' => 'کشیده', 'value' => 'stretch'],
                        ['label' => 'ابتدا', 'value' => 'start'],
                        ['label' => 'وسط', 'value' => 'center'],
                        ['label' => 'انتها', 'value' => 'end'],
                    ],
                ],
            ]),
            parts: ['root' => '.nb-grid'],
            supports: ['children'],
            renderer: static fn (array $s, string $childrenHtml, string $class): string => sprintf(
                '<div class="nb-grid %s">%s</div>',
                $class,
                $childrenHtml,
            ),
            elementorType: 'container',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'image_carousel',
            label: 'اسلایدر تصاویر',
            category: 'media',
            icon: 'gallery-horizontal',
            keywords: ['carousel', 'slider', 'gallery', 'اسلایدر'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'images' => [
                    'type' => 'gallery',
                    'tab' => 'content',
                    'section' => 'تصاویر',
                    'label' => 'آدرس تصاویر (هر خط یک آدرس)',
                    'default' => '',
                ],
                'slides_to_show' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'تنظیمات پخش',
                    'label' => 'تعداد در نما',
                    'default' => 3,
                    'min' => 1,
                    'max' => 6,
                    'responsive' => true,
                ],
                'slides_to_scroll' => [
                    'type' => 'number',
                    'tab' => 'content',
                    'section' => 'تنظیمات پخش',
                    'label' => 'تعداد در حرکت',
                    'default' => 1,
                    'min' => 1,
                    'max' => 6,
                ],
                'arrows' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'ناوبری', 'label' => 'فلش‌های قبلی/بعدی', 'default' => true],
                'dots' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'ناوبری', 'label' => 'نقطه‌های ناوبری', 'default' => true],
                'autoplay' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'تنظیمات پخش', 'label' => 'پخش خودکار', 'default' => false],
                'pause_on_hover' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'تنظیمات پخش', 'label' => 'توقف با هاور', 'default' => true],
                'infinite' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'تنظیمات پخش', 'label' => 'چرخش بی‌نهایت', 'default' => true],
                'speed' => ['type' => 'number', 'tab' => 'content', 'section' => 'تنظیمات پخش', 'label' => 'سرعت (ms)', 'default' => 4000, 'min' => 500, 'max' => 15000],
            ]),
            parts: ['wrapper' => '.nb-image-carousel', 'track' => '.nb-carousel-track', 'slide' => '.nb-carousel-slide'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = $s['images'] ?? '';
                if (is_array($raw)) {
                    $urls = array_values(array_filter(array_map(static fn (mixed $u): string => is_scalar($u) ? trim((string) $u) : '', $raw), static fn (string $u): bool => $u !== ''));
                } else {
                    $str = is_scalar($raw) ? (string) $raw : '';
                    $urls = array_values(array_filter(array_map('trim', explode("\n", $str)), static fn (string $u): bool => $u !== ''));
                }

                $slides = [];
                foreach ($urls as $idx => $u) {
                    $safe = ContentSanitizer::sanitizeUrl($u);
                    if ($safe !== '' && $safe !== '#') {
                        $loading = $idx === 0 ? 'eager' : 'lazy';
                        $slides[] = '<div class="nb-carousel-slide" role="group" aria-roledescription="slide"><img src="'.e($safe)."\" alt=\"\" loading=\"{$loading}\" decoding=\"async\"></div>";
                    }
                }

                $showArrows = ($s['arrows'] ?? true) === true;
                $showDots = ($s['dots'] ?? true) === true;
                $autoplay = ! empty($s['autoplay']) ? 'true' : 'false';
                $infinite = ($s['infinite'] ?? true) !== false ? 'true' : 'false';
                $pauseHover = ($s['pause_on_hover'] ?? true) !== false ? 'true' : 'false';
                $speed = is_numeric($s['speed'] ?? null) ? max(500, min(15000, (int) $s['speed'])) : 4000;
                $toShow = is_numeric($s['slides_to_show'] ?? null) ? max(1, min(6, (int) $s['slides_to_show'])) : 3;
                $toScroll = is_numeric($s['slides_to_scroll'] ?? null) ? max(1, min(6, (int) $s['slides_to_scroll'])) : 1;

                $arrowsHtml = $showArrows && count($slides) > 1
                    ? '<div class="nb-carousel-controls"><button type="button" class="nb-carousel-prev" aria-label="اسلاید قبلی">‹</button><button type="button" class="nb-carousel-next" aria-label="اسلاید بعدی">›</button></div>'
                    : '';

                $dotsHtml = '';
                if ($showDots && count($slides) > 1) {
                    $dotBtns = [];
                    foreach ($slides as $idx => $_) {
                        $current = $idx === 0 ? ' aria-current="true"' : '';
                        $dotBtns[] = '<button type="button" class="nb-carousel-dot" aria-label="اسلاید '.($idx + 1)."\"{$current}></button>";
                    }
                    $dotsHtml = '<div class="nb-carousel-dots" role="tablist">'.implode('', $dotBtns).'</div>';
                }

                return "<div class=\"nb-image-carousel {$class}\" data-nv-carousel data-slides-show=\"{$toShow}\" data-slides-scroll=\"{$toScroll}\" data-autoplay=\"{$autoplay}\" data-pause-hover=\"{$pauseHover}\" data-infinite=\"{$infinite}\" data-speed=\"{$speed}\" role=\"region\" aria-roledescription=\"carousel\" aria-label=\"اسلایدر تصاویر\"><div class=\"nb-carousel-track\">".implode('', $slides)."</div>{$arrowsHtml}{$dotsHtml}</div>";
            },
            elementorType: 'image-carousel',
            styles: ['.nb-image-carousel { position: relative; overflow: hidden; } .nb-carousel-track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; } .nb-carousel-slide { flex: 0 0 auto; scroll-snap-align: start; } .nb-carousel-slide img { display: block; max-inline-size: 100%; border-radius: 8px; }'],
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'shortcode',
            label: 'کد کوتاه (Shortcode)',
            category: 'basic',
            icon: 'braces',
            keywords: ['shortcode', 'کد کوتاه'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'code' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'کد کوتاه',
                    'label' => 'نام کد کوتاه (بدون اجرا در حالت غیرمجاز)',
                    'placeholder' => '[novera_year]',
                    'default' => '',
                ],
            ]),
            parts: ['wrapper' => '.nb-shortcode'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $raw = trim(is_scalar($s['code'] ?? null) ? (string) $s['code'] : '');
                if ($raw === '') {
                    return "<div class=\"nb-shortcode {$class}\" data-shortcode-empty=\"true\"></div>";
                }
                $safeName = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', trim($raw, "[] \t\n\r"));
                if ($safeName === '') {
                    return "<div class=\"nb-shortcode nb-shortcode-invalid {$class}\"></div>";
                }

                return "<div class=\"nb-shortcode {$class}\" data-shortcode=\"{$safeName}\"></div>";
            },
            elementorType: 'shortcode',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'audio',
            label: 'پخش‌کننده صوت',
            category: 'media',
            icon: 'volume-2',
            keywords: ['audio', 'music', 'podcast', 'صوت', 'پادکست'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'url' => ['type' => 'url', 'tab' => 'content', 'section' => 'منبع صوتی', 'label' => 'آدرس فایل صوتی', 'default' => '', 'dynamic' => true],
                'title' => ['type' => 'text', 'tab' => 'content', 'section' => 'منبع صوتی', 'label' => 'عنوان', 'default' => ''],
                'controls' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'نمایش کنترل‌ها', 'default' => true],
                'loop' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'تکرار خودکار', 'default' => false],
                'autoplay' => ['type' => 'toggle', 'tab' => 'content', 'section' => 'گزینه‌های پخش', 'label' => 'پخش خودکار', 'default' => false],
            ]),
            parts: ['wrapper' => '.nb-audio', 'player' => '.nb-audio audio'],
            supports: ['dynamic'],
            renderer: static function (array $s, string $c, string $class): string {
                $url = e(ContentSanitizer::sanitizeUrl(is_scalar($s['url'] ?? null) ? (string) $s['url'] : ''));
                $title = e(is_scalar($s['title'] ?? null) ? (string) $s['title'] : '');
                if ($url === '' || $url === '#') {
                    return "<figure class=\"nb-audio {$class}\" data-audio-empty=\"true\"></figure>";
                }
                $attrs = [];
                if (($s['controls'] ?? true) !== false) {
                    $attrs[] = 'controls';
                }
                if (! empty($s['loop'])) {
                    $attrs[] = 'loop';
                }
                if (! empty($s['autoplay'])) {
                    $attrs[] = 'autoplay';
                }
                $caption = $title !== '' ? "<figcaption class=\"nb-audio-title\">{$title}</figcaption>" : '';
                $attrStr = $attrs !== [] ? ' '.implode(' ', $attrs) : '';

                return "<figure class=\"nb-audio {$class}\">{$caption}<audio preload=\"metadata\"{$attrStr}><source src=\"{$url}\"></audio></figure>";
            },
            elementorType: 'audio',
            styles: ['.nb-audio audio { inline-size: 100%; }'],
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'sidebar',
            label: 'نوار کناری (Sidebar)',
            category: 'layout',
            icon: 'panel-right',
            keywords: ['sidebar', 'widgets', 'نوار کناری'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'area' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'ناحیه ابزارک',
                    'label' => 'شناسه ناحیه تم',
                    'default' => 'primary',
                ],
            ]),
            parts: ['wrapper' => '.nb-sidebar'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $area = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', is_scalar($s['area'] ?? null) ? (string) $s['area'] : 'primary');

                return "<aside class=\"nb-sidebar {$class}\" data-sidebar-area=\"{$area}\" aria-label=\"نوار کناری\"></aside>";
            },
            elementorType: 'sidebar',
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'read_more',
            label: 'ادامه مطلب (Read More)',
            category: 'basic',
            icon: 'more-horizontal',
            keywords: ['read more', 'excerpt', 'ادامه مطلب'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'text' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'محتوا',
                    'label' => 'متن لینک',
                    'default' => 'ادامه مطلب',
                ],
            ]),
            parts: ['wrapper' => '.nb-read-more'],
            supports: [],
            renderer: static function (array $s, string $c, string $class): string {
                $text = e(is_scalar($s['text'] ?? null) ? (string) $s['text'] : 'ادامه مطلب');

                return "<span class=\"nb-read-more {$class}\" data-read-more=\"true\">{$text}</span>";
            },
            elementorType: 'read-more',
            styles: ['.nb-read-more { display: inline-block; font-weight: 600; }'],
        ));

        $registry->registerWidget(new WidgetDefinition(
            type: 'text_path',
            label: 'متن روی مسیر (Text Path)',
            category: 'basic',
            icon: 'spline',
            keywords: ['text path', 'svg', 'wave', 'متن منحنی'],
            tier: WidgetDefinition::TIER_FREE,
            isDynamic: false,
            controls: ControlSchema::normalize([
                'text' => [
                    'type' => 'text',
                    'tab' => 'content',
                    'section' => 'متن و مسیر',
                    'label' => 'متن',
                    'default' => 'متن روی مسیر',
                ],
                'path_type' => [
                    'type' => 'select',
                    'tab' => 'content',
                    'section' => 'متن و مسیر',
                    'label' => 'نوع مسیر',
                    'default' => 'wave',
                    'options' => [
                        ['label' => 'موج', 'value' => 'wave'],
                        ['label' => 'کمان', 'value' => 'arc'],
                        ['label' => 'دایره', 'value' => 'circle'],
                    ],
                ],
                'url' => [
                    'type' => 'url',
                    'tab' => 'content',
                    'section' => 'متن و مسیر',
                    'label' => 'لینک (اختیاری)',
                    'default' => '',
                ],
                'show_path' => [
                    'type' => 'toggle',
                    'tab' => 'content',
                    'section' => 'متن و مسیر',
                    'label' => 'نمایش خط مسیر',
                    'default' => false,
                ],
            ]),
            parts: ['wrapper' => '.nb-text-path', 'svg' => '.nb-text-path svg'],
            supports: ['link'],
            renderer: static function (array $s, string $c, string $class): string {
                $text = e(is_scalar($s['text'] ?? null) ? (string) $s['text'] : '');
                $pathType = is_scalar($s['path_type'] ?? null) ? strtolower((string) $s['path_type']) : 'wave';
                $d = match ($pathType) {
                    'arc' => 'M 20 120 A 130 90 0 0 1 280 120',
                    'circle' => 'M 150, 150 m -80, 0 a 80,80 0 1,1 160,0 a 80,80 0 1,1 -160,0',
                    default => 'M 10 90 Q 80 10 150 90 T 290 90',
                };
                $pathId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $class) ?: 'nb-path';
                $showPath = ! empty($s['show_path']) ? ' nb-text-path-visible' : '';
                $textEl = "<text class=\"nb-text-path-label\"><textPath href=\"#{$pathId}-d\" startOffset=\"50%\" text-anchor=\"middle\">{$text}</textPath></text>";
                $url = ContentSanitizer::sanitizeUrl(is_scalar($s['url'] ?? null) ? (string) $s['url'] : '');
                if ($url !== '' && $url !== '#') {
                    $textEl = '<a href="'.e($url)."\">{$textEl}</a>";
                }

                return "<div class=\"nb-text-path{$showPath} {$class}\"><svg viewBox=\"0 0 300 180\" role=\"img\" aria-label=\"{$text}\"><defs><path id=\"{$pathId}-d\" d=\"{$d}\"/></defs><path class=\"nb-text-path-stroke\" d=\"{$d}\" fill=\"none\"/>{$textEl}</svg></div>";
            },
            elementorType: 'text-path',
            styles: ['.nb-text-path svg { inline-size: 100%; block-size: auto; } .nb-text-path-stroke { stroke: transparent; } .nb-text-path-visible .nb-text-path-stroke { stroke: currentColor; stroke-opacity: 0.35; }'],
        ));
    }
}
