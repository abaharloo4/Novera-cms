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
        $rootRule = $this->styleCompiler->compileRootTokens($docMeta);
        $baseRules = $this->baseBlockRules($html);
        $cssParts = array_merge($rootRule !== '' ? [$rootRule] : [], $baseRules, $desktopRules);
        if ($tabletRules !== []) {
            $cssParts[] = "@media (max-width: 1024px) {\n".implode("\n", $tabletRules)."\n}";
        }
        if ($mobileRules !== []) {
            $cssParts[] = "@media (max-width: 767px) {\n".implode("\n", $mobileRules)."\n}";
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

        $this->styleCompiler->collect($class, $type, $settings, $style, $meta, $desktopRules, $tabletRules, $mobileRules, $allowCustomCss);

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
        if (is_string($meta['custom_classes'] ?? null) && $meta['custom_classes'] !== '') {
            $classList[] = $meta['custom_classes'];
        }
        $combinedClass = implode(' ', $classList);

        $block = $this->registry->get($type);

        if ($block === null) {
            return sprintf('<div class="nb-placeholder %s" data-missing-block="%s"></div>', $combinedClass, e($type));
        }

        if ($block->isDynamic) {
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

        $rendered = ($block->renderer)($settings, $childrenHtml, $combinedClass);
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
     * @return list<string>
     */
    private function baseBlockRules(string $html): array
    {
        $rules = [];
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
        if (str_contains($html, 'nb-hide-desktop')) {
            $rules[] = '@media (min-width: 1025px) { .nb-hide-desktop { display: none !important; } }';
        }
        if (str_contains($html, 'nb-hide-tablet')) {
            $rules[] = '@media (min-width: 768px) and (max-width: 1024px) { .nb-hide-tablet { display: none !important; } }';
        }
        if (str_contains($html, 'nb-hide-mobile')) {
            $rules[] = '@media (max-width: 767px) { .nb-hide-mobile { display: none !important; } }';
        }

        return $rules;
    }
}
