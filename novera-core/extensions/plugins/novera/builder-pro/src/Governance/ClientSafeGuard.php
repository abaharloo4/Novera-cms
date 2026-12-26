<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Governance;

use RuntimeException;

/**
 * Enforces Locked Regions and Client-Safe Mode server-side so restricted clients
 * cannot alter page structure or delete locked sections even via direct API calls.
 */
final class ClientSafeGuard
{
    /** @var list<string> */
    private const CLIENT_EDITABLE_SETTINGS = ['text', 'html', 'label', 'src', 'alt', 'url'];

    /**
     * @param  array<string, mixed>  $previousDoc
     * @param  array<string, mixed>  $incomingDoc
     */
    public function assertClientSafeMutation(array $previousDoc, array $incomingDoc): void
    {
        $prevSections = is_array($previousDoc['sections'] ?? null) ? $previousDoc['sections'] : [];
        $nextSections = is_array($incomingDoc['sections'] ?? null) ? $incomingDoc['sections'] : [];

        $this->assertSameStructure($prevSections, $nextSections);
    }

    /**
     * @param  array<int, mixed>  $prevNodes
     * @param  array<int, mixed>  $nextNodes
     */
    private function assertSameStructure(array $prevNodes, array $nextNodes): void
    {
        if (count($prevNodes) !== count($nextNodes)) {
            throw new RuntimeException('Client-Safe Mode forbids adding or removing nodes.');
        }

        foreach ($prevNodes as $idx => $prev) {
            $next = $nextNodes[$idx] ?? null;
            if (! is_array($prev) || ! is_array($next)) {
                throw new RuntimeException('Invalid node structure.');
            }

            if (($prev['id'] ?? null) !== ($next['id'] ?? null) || ($prev['type'] ?? null) !== ($next['type'] ?? null)) {
                throw new RuntimeException('Client-Safe Mode forbids reordering or changing node types.');
            }

            if (($prev['locked'] ?? false) === true && $prev !== $next) {
                $id = is_string($prev['id'] ?? null) ? $prev['id'] : 'unknown';
                throw new RuntimeException("Locked region [{$id}] cannot be modified.");
            }

            $prevSettings = is_array($prev['settings'] ?? null) ? $prev['settings'] : [];
            $nextSettings = is_array($next['settings'] ?? null) ? $next['settings'] : [];

            foreach ($nextSettings as $key => $val) {
                if (($prevSettings[$key] ?? null) !== $val && ! in_array($key, self::CLIENT_EDITABLE_SETTINGS, true)) {
                    throw new RuntimeException("Client-Safe Mode forbids modifying setting [{$key}].");
                }
            }

            $prevChildren = is_array($prev['children'] ?? null) ? $prev['children'] : [];
            $nextChildren = is_array($next['children'] ?? null) ? $next['children'] : [];
            $this->assertSameStructure($prevChildren, $nextChildren);
        }
    }
}
