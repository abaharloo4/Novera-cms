<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class PublishQualityChecker
{
    /**
     * Audit a Page Builder document before publishing for accessibility, SEO, and link quality issues.
     *
     * @param  array<string, mixed>  $document
     * @return array{warnings: list<array{node_id: string, code: string, message: string, severity: string}>, errors: list<array{node_id: string, code: string, message: string, severity: string}>}
     */
    public function check(array $document): array
    {
        $warnings = [];
        $errors = [];
        $lastHeadingLevel = 0;

        $sections = is_array($document['sections'] ?? null) ? $document['sections'] : [];
        foreach ($sections as $section) {
            if (is_array($section)) {
                /** @var array<string, mixed> $sectionArray */
                $sectionArray = $section;
                $this->walkNode($sectionArray, $lastHeadingLevel, $warnings, $errors);
            }
        }

        return [
            'warnings' => $warnings,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<array{node_id: string, code: string, message: string, severity: string}>  $warnings
     * @param  list<array{node_id: string, code: string, message: string, severity: string}>  $errors
     */
    private function walkNode(array $node, int &$lastHeadingLevel, array &$warnings, array &$errors): void
    {
        $id = is_string($node['id'] ?? null) ? $node['id'] : 'unknown';
        $type = is_string($node['type'] ?? null) ? $node['type'] : '';
        /** @var array<string, mixed> $settings */
        $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

        if ($type === 'heading') {
            $level = is_numeric($settings['level'] ?? null) ? max(1, min(6, (int) $settings['level'])) : 2;
            if ($lastHeadingLevel > 0 && $level > $lastHeadingLevel + 1) {
                $warnings[] = [
                    'node_id' => $id,
                    'code' => 'heading_skip',
                    'message' => "سطح تیتر از H{$lastHeadingLevel} به H{$level} پریده است.",
                    'severity' => 'warning',
                ];
            }
            $lastHeadingLevel = $level;
        }

        if ($type === 'image' || $type === 'image_box') {
            $src = is_scalar($settings['src'] ?? null) ? trim((string) $settings['src']) : '';
            $alt = is_scalar($settings['alt'] ?? null) ? trim((string) $settings['alt']) : '';
            if ($src !== '' && $alt === '') {
                $warnings[] = [
                    'node_id' => $id,
                    'code' => 'missing_alt',
                    'message' => 'تصویر فاقد متن جایگزین (Alt) است.',
                    'severity' => 'warning',
                ];
            }
        }

        if ($type === 'button') {
            $url = is_scalar($settings['url'] ?? null) ? trim((string) $settings['url']) : '';
            if ($url === '' || $url === '#') {
                $warnings[] = [
                    'node_id' => $id,
                    'code' => 'empty_link',
                    'message' => 'لینک دکمه خالی یا پیش‌فرض (#) است.',
                    'severity' => 'warning',
                ];
            }
        }

        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $this->walkNode($childArray, $lastHeadingLevel, $warnings, $errors);
                }
            }
        }
    }
}
