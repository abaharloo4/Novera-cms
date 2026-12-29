<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use InvalidArgumentException;

final class DocumentMigrator
{
    public const int CURRENT_VERSION = 2;

    /**
     * Upgrade supported legacy document payloads (v1) to v2 idempotently.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function migrate(array $document): array
    {
        $version = $document['schema_version'] ?? null;
        if ($version !== 1 && $version !== self::CURRENT_VERSION) {
            throw new InvalidArgumentException('Unsupported or missing document schema_version (expected 1 or 2).');
        }

        $sections = [];
        if (isset($document['sections']) && is_array($document['sections'])) {
            foreach ($document['sections'] as $section) {
                $sections[] = is_array($section) ? $this->migrateNode($section) : $section;
            }
        }

        return [
            'schema_version' => self::CURRENT_VERSION,
            'type' => is_string($document['type'] ?? null) ? $document['type'] : 'page',
            'meta' => is_array($document['meta'] ?? null) ? $document['meta'] : [],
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

        $migrated = [
            'id' => $node['id'] ?? '',
            'type' => $node['type'] ?? '',
            'schema_version' => is_int($node['schema_version'] ?? null) ? $node['schema_version'] : 1,
            'label' => is_string($node['label'] ?? null) ? $node['label'] : '',
            'locked' => (bool) ($node['locked'] ?? false),
            'hidden' => (bool) ($node['hidden'] ?? false),
            'settings' => is_array($node['settings'] ?? null) ? $node['settings'] : [],
            'style' => is_array($node['style'] ?? null) ? $node['style'] : [],
            'visibility' => $visibility,
            'motion' => is_array($node['motion'] ?? null) ? $node['motion'] : [],
            'meta' => is_array($node['meta'] ?? null) ? $node['meta'] : [],
            'bindings' => is_array($node['bindings'] ?? null) ? $node['bindings'] : [],
            'conditions' => is_array($node['conditions'] ?? null) ? $node['conditions'] : [],
            'children' => $children,
        ];

        return $migrated;
    }
}
