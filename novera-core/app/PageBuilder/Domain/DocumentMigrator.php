<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use InvalidArgumentException;

final class DocumentMigrator
{
    public const int CURRENT_VERSION = 3;

    /** @var list<string> */
    public const array DOCUMENT_TYPES = [
        'page',
        'header',
        'footer',
        'single',
        'archive',
        'search',
        '404',
        'popup',
        'loop-item',
        'section',
    ];

    /**
     * Upgrade supported legacy document payloads (v1/v2) to v3 idempotently.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function migrate(array $document): array
    {
        $version = $document['schema_version'] ?? null;
        if ($version !== 1 && $version !== 2 && $version !== self::CURRENT_VERSION) {
            throw new InvalidArgumentException('Unsupported or missing document schema_version (expected 1, 2, or 3).');
        }

        $sections = [];
        if (isset($document['sections']) && is_array($document['sections'])) {
            foreach ($document['sections'] as $section) {
                $sections[] = is_array($section) ? $this->migrateNode($section) : $section;
            }
        }

        /** @var array<string, mixed> $meta */
        $meta = is_array($document['meta'] ?? null) ? $document['meta'] : [];

        return [
            'schema_version' => self::CURRENT_VERSION,
            'type' => is_string($document['type'] ?? null) && $document['type'] !== '' ? $document['type'] : 'page',
            'meta' => $meta,
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function migrateNode(array $node): array
    {
        $children = [];
        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $children[] = $this->migrateNode($childArray);
                }
            }
        }

        $rawVisibility = is_array($node['visibility'] ?? null) ? $node['visibility'] : [];
        $visibility = [
            'desktop' => array_key_exists('desktop', $rawVisibility) ? (bool) $rawVisibility['desktop'] : true,
            'tablet' => array_key_exists('tablet', $rawVisibility) ? (bool) $rawVisibility['tablet'] : true,
            'mobile' => array_key_exists('mobile', $rawVisibility) ? (bool) $rawVisibility['mobile'] : true,
        ];

        $rawClasses = is_array($node['classes'] ?? null) ? $node['classes'] : [];
        $classes = [];
        foreach ($rawClasses as $cls) {
            if (is_string($cls) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_\-]*$/', $cls) === 1) {
                $classes[] = $cls;
            }
        }

        return [
            'id' => $node['id'] ?? '',
            'type' => $node['type'] ?? '',
            'schema_version' => is_int($node['schema_version'] ?? null) ? $node['schema_version'] : 1,
            'label' => is_string($node['label'] ?? null) ? $node['label'] : '',
            'locked' => (bool) ($node['locked'] ?? false),
            'hidden' => (bool) ($node['hidden'] ?? false),
            'settings' => is_array($node['settings'] ?? null) ? $node['settings'] : [],
            'style' => is_array($node['style'] ?? null) ? $node['style'] : [],
            'classes' => array_values(array_unique($classes)),
            'visibility' => $visibility,
            'motion' => is_array($node['motion'] ?? null) ? $node['motion'] : [],
            'meta' => is_array($node['meta'] ?? null) ? $node['meta'] : [],
            'bindings' => is_array($node['bindings'] ?? null) ? $node['bindings'] : [],
            'conditions' => is_array($node['conditions'] ?? null) ? $node['conditions'] : [],
            'children' => $children,
        ];
    }
}
