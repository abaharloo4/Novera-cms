<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class CompilerService
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly DocumentSchemaValidator $validator,
        private readonly StyleCompiler $styleCompiler = new StyleCompiler,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     * @return array{html: string, css: string, dynamic_slots: array<string, array<string, mixed>>, content_hash: string}
     */
    public function compile(array $document, bool $allowCustomCss = false, bool $previewMode = false): array
    {
        $validated = $this->validator->validate($document, $this->registry);

        $desktopRules = [];
        $tabletRules = [];
        $mobileRules = [];
        $dynamicSlots = [];
        $htmlParts = [];

        /** @var list<array<string, mixed>> $sections */
        $sections = $validated['sections'];

        foreach ($sections as $section) {
            $htmlParts[] = $this->compileNode($section, $desktopRules, $tabletRules, $mobileRules, $dynamicSlots, $allowCustomCss, $previewMode);
        }

        $html = implode("\n", $htmlParts);
        /** @var array<string, mixed> $docMeta */
        $docMeta = is_array($validated['meta'] ?? null) ? $validated['meta'] : [];
        $breakpoints = $this->resolveBreakpoints($docMeta);
        $rootRule = $this->styleCompiler->compileRootTokens($docMeta);
        $baseRules = $this->baseBlockRules($html, $breakpoints);
        $cssParts = array_merge($rootRule !== '' ? [$rootRule] : [], $baseRules, $desktopRules);
        if ($tabletRules !== []) {
            $cssParts[] = "@media (max-width: {$breakpoints['tablet']}px) {\n".implode("\n", $tabletRules)."\n}";
        }
        if ($mobileRules !== []) {
            $cssParts[] = "@media (max-width: {$breakpoints['mobile']}px) {\n".implode("\n", $mobileRules)."\n}";
        }

        $html = implode("\n", $htmlParts);
        $css = implode("\n", $cssParts);
        $hashHtml = $previewMode
            ? (string) preg_replace('/ data-node-(?:id|type)="[^"]*"/', '', $html)
            : $html;

        return [
            'html' => $html,
            'css' => $css,
            'dynamic_slots' => $dynamicSlots,
            'content_hash' => hash('sha256', $hashHtml."\n".$css),
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $desktopRules
     * @param  list<string>  $tabletRules
     * @param  list<string>  $mobileRules
     * @param  array<string, array<string, mixed>>  $dynamicSlots
     */
    private function compileNode(
        array $node,
        array &$desktopRules,
        array &$tabletRules,
        array &$mobileRules,
        array &$dynamicSlots,
        bool $allowCustomCss,
        bool $previewMode,
    ): string {
        $id = is_string($node['id'] ?? null) ? $node['id'] : 'node';
        $type = is_string($node['type'] ?? null) ? $node['type'] : '';
        $class = 'nb-n-'.$id;

        /** @var array<string, mixed> $style */
        $style = is_array($node['style'] ?? null) ? $node['style'] : [];
        /** @var array<string, mixed> $settings */
        $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];
        /** @var array<string, mixed> $meta */
        $meta = is_array($node['meta'] ?? null) ? $node['meta'] : [];

        $widget = $this->registry->getWidget($type);

        $this->styleCompiler->collect(
            $class,
            $type,
            $settings,
            $style,
            $meta,
            $desktopRules,
            $tabletRules,
            $mobileRules,
            $allowCustomCss,
            $widget !== null ? $widget->controls : [],
        );

        /** @var array<string, mixed> $motion */
        $motion = is_array($node['motion'] ?? null) ? $node['motion'] : [];
        $this->collectMotionRules($class, $motion, $desktopRules);

        $classList = [$class];
        /** @var array<string, mixed> $visibility */
        $visibility = is_array($node['visibility'] ?? null) ? $node['visibility'] : [];
        if (($visibility['desktop'] ?? true) === false) {
            $classList[] = 'nb-hide-desktop';
        }
        if (($visibility['tablet'] ?? true) === false) {
            $classList[] = 'nb-hide-tablet';
        }
        if (($visibility['mobile'] ?? true) === false) {
            $classList[] = 'nb-hide-mobile';
        }
        if (is_array($node['classes'] ?? null)) {
            foreach ($node['classes'] as $nodeClass) {
                if (is_string($nodeClass) && $nodeClass !== '') {
                    $classList[] = $nodeClass;
                }
            }
        }
        if (is_string($meta['custom_classes'] ?? null) && $meta['custom_classes'] !== '') {
            $classList[] = $meta['custom_classes'];
        }
        $combinedClass = implode(' ', $classList);

        if ($type === 'unsupported') {
            if (! $previewMode) {
                return '';
            }

            return sprintf(
                '<div class="nb-unsupported %s" data-node-id="%s" data-node-type="unsupported">ویجت پشتیبانی‌نشده</div>',
                $combinedClass,
                e($id),
            );
        }

        if ($widget === null) {
            return sprintf('<div class="nb-placeholder %s" data-missing-block="%s"></div>', $combinedClass, e($type));
        }

        if ($widget->isDynamic) {
            $dynamicSlots[$id] = [
                'type' => $type,
                'settings' => $settings,
                'bindings' => $node['bindings'] ?? [],
                'conditions' => $node['conditions'] ?? [],
                'class' => $combinedClass,
            ];

            return "<!-- @novera:slot:{$id} -->";
        }

        $childrenHtml = '';
        if (isset($node['children']) && is_array($node['children'])) {
            $parts = [];
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $parts[] = $this->compileNode($childArray, $desktopRules, $tabletRules, $mobileRules, $dynamicSlots, $allowCustomCss, $previewMode);
                }
            }
            $childrenHtml = implode("\n", $parts);
        }

        $rendered = ($widget->renderer)($settings, $childrenHtml, $combinedClass);
        if (! $previewMode) {
            return $rendered;
        }

        $safeId = e($id);
        $safeType = e($type);

        return (string) preg_replace(
            '/^(\s*<[a-zA-Z0-9]+)(\s|>)/',
            "$1 data-node-id=\"{$safeId}\" data-node-type=\"{$safeType}\"$2",
            $rendered,
            1,
        );
    }

    /**
     * @param  array<string, mixed>  $motion
     * @param  list<string>  $desktopRules
     */
    private function collectMotionRules(string $class, array $motion, array &$desktopRules): void
    {
        $entrance = is_string($motion['entrance'] ?? null) ? strtolower(trim($motion['entrance'])) : '';
        $allowed = [
            'fade-in' => 'opacity: 0; animation-name: nv-fade-in;',
            'slide-up' => 'opacity: 0; transform: translateY(16px); animation-name: nv-slide-up;',
            'slide-start' => 'opacity: 0; transform: translateX(16px); animation-name: nv-slide-start;',
            'zoom-in' => 'opacity: 0; transform: scale(0.96); animation-name: nv-zoom-in;',
        ];
        if (! isset($allowed[$entrance])) {
            return;
        }

        $duration = is_numeric($motion['duration'] ?? null) ? max(100, min(2000, (int) $motion['duration'])) : 400;
        $delay = is_numeric($motion['delay'] ?? null) ? max(0, min(3000, (int) $motion['delay'])) : 0;

        $desktopRules[] = ".{$class} { {$allowed[$entrance]} animation-duration: {$duration}ms; animation-delay: {$delay}ms; animation-fill-mode: both; }";
        $desktopRules[] = "@media (prefers-reduced-motion: reduce) { .{$class} { animation: none !important; opacity: 1 !important; transform: none !important; } }";
    }

    /**
     * @param  array<string, mixed>  $docMeta
     * @return array{tablet: int, mobile: int}
     */
    private function resolveBreakpoints(array $docMeta): array
    {
        $raw = is_array($docMeta['breakpoints'] ?? null) ? $docMeta['breakpoints'] : [];
        $tablet = is_numeric($raw['tablet'] ?? null) ? max(480, min(1440, (int) $raw['tablet'])) : 1024;
        $mobile = is_numeric($raw['mobile'] ?? null) ? max(320, min($tablet - 1, (int) $raw['mobile'])) : 767;

        return [
            'tablet' => $tablet,
            'mobile' => $mobile,
        ];
    }

    /**
     * @param  array{tablet: int, mobile: int}  $breakpoints
     * @return list<string>
     */
    private function baseBlockRules(string $html, array $breakpoints = ['tablet' => 1024, 'mobile' => 767]): array
    {
        $rules = [];
        $desktopMin = $breakpoints['tablet'] + 1;
        $tabletMin = $breakpoints['mobile'] + 1;
        if (str_contains($html, 'nb-video-el')) {
            $rules[] = '.nb-video-el { inline-size: 100%; border-radius: 8px; }';
        }
        if (str_contains($html, 'nb-icon ')) {
            $rules[] = '.nb-icon { display: inline-flex; align-items: center; justify-content: center; }';
        }
        if (str_contains($html, 'nb-icon-list')) {
            $rules[] = '.nb-icon-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; }';
        }
        if (str_contains($html, 'nb-embed') || str_contains($html, 'nb-aparat')) {
            $rules[] = '.nb-embed iframe, .nb-aparat iframe { inline-size: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 8px; }';
        }
        if (str_contains($html, 'nb-grid')) {
            $rules[] = '.nb-grid { display: grid; gap: 24px; }';
        }
        if (str_contains($html, 'nb-image-carousel')) {
            $rules[] = '.nb-image-carousel { position: relative; overflow: hidden; } .nb-carousel-track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; } .nb-carousel-slide { flex: 0 0 auto; scroll-snap-align: start; } .nb-carousel-slide img { display: block; max-inline-size: 100%; border-radius: 8px; }';
        }
        if (str_contains($html, 'nb-audio')) {
            $rules[] = '.nb-audio audio { inline-size: 100%; }';
        }
        if (str_contains($html, 'nb-text-path')) {
            $rules[] = '.nb-text-path svg { inline-size: 100%; block-size: auto; } .nb-text-path-stroke { stroke: transparent; } .nb-text-path-visible .nb-text-path-stroke { stroke: currentColor; stroke-opacity: 0.35; }';
        }
        if (str_contains($html, 'nb-rich-dropcap')) {
            $rules[] = '.nb-rich-dropcap p:first-of-type::first-letter { font-size: 2.5em; font-weight: 700; line-height: 1; padding-inline-end: 0.15em; }';
        }
        if (str_contains($html, 'nb-read-more')) {
            $rules[] = '.nb-read-more { display: inline-block; font-weight: 600; }';
        }
        if (str_contains($html, 'nb-hide-desktop')) {
            $rules[] = "@media (min-width: {$desktopMin}px) { .nb-hide-desktop { display: none !important; } }";
        }
        if (str_contains($html, 'nb-hide-tablet')) {
            $rules[] = "@media (min-width: {$tabletMin}px) and (max-width: {$breakpoints['tablet']}px) { .nb-hide-tablet { display: none !important; } }";
        }
        if (str_contains($html, 'nb-hide-mobile')) {
            $rules[] = "@media (max-width: {$breakpoints['mobile']}px) { .nb-hide-mobile { display: none !important; } }";
        }

        return $rules;
    }
}
