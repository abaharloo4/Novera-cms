<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class ComponentUsageService
{
    /**
     * Count how many times a reusable component ID is referenced across a list of documents.
     *
     * @param  list<array<string, mixed>>  $documents
     */
    public function countUsage(array $documents, string $componentId): int
    {
        $count = 0;
        foreach ($documents as $doc) {
            $sections = is_array($doc['sections'] ?? null) ? $doc['sections'] : [];
            foreach ($sections as $section) {
                if (is_array($section)) {
                    /** @var array<string, mixed> $sectionArray */
                    $sectionArray = $section;
                    $count += $this->countInNode($sectionArray, $componentId);
                }
            }
        }

        return $count;
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     */
    public function canDelete(array $documents, string $componentId): bool
    {
        return $this->countUsage($documents, $componentId) === 0;
    }

    /**
     * Replace a component reference node with an independent copy of its source node.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $sourceNode
     * @return array<string, mixed>
     */
    public function detach(array $document, string $instanceNodeId, array $sourceNode): array
    {
        $sections = is_array($document['sections'] ?? null) ? $document['sections'] : [];
        $updated = [];
        foreach ($sections as $section) {
            if (is_array($section)) {
                /** @var array<string, mixed> $sectionArray */
                $sectionArray = $section;
                $updated[] = $this->replaceNode($sectionArray, $instanceNodeId, $sourceNode);
            }
        }

        $document['sections'] = $updated;

        return $document;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function countInNode(array $node, string $componentId): int
    {
        $count = 0;
        $type = is_string($node['type'] ?? null) ? $node['type'] : '';
        $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

        if ($type === 'component' && ($settings['component_id'] ?? null) === $componentId) {
            $count++;
        }

        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $count += $this->countInNode($childArray, $componentId);
                }
            }
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $sourceNode
     * @return array<string, mixed>
     */
    private function replaceNode(array $node, string $targetId, array $sourceNode): array
    {
        if (($node['id'] ?? null) === $targetId) {
            $detached = $sourceNode;
            $detached['id'] = $targetId;

            return $detached;
        }

        if (isset($node['children']) && is_array($node['children'])) {
            $nextChildren = [];
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $nextChildren[] = $this->replaceNode($childArray, $targetId, $sourceNode);
                }
            }
            $node['children'] = $nextChildren;
        }

        return $node;
    }
}
