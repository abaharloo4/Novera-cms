<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use App\Core\Contracts\HookBusInterface;
use App\Plugins\Registries\ExtensionRegistry;

final class SlotHydrator
{
    public function __construct(
        private readonly HookBusInterface $hooks,
        private readonly ?ExtensionRegistry $extensions = null,
    ) {}

    /**
     * Hydrate dynamic slot comments (<!-- @novera:slot:{id} -->) and data-nv-slot placeholders.
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, array<string, mixed>>  $dynamicSlots
     */
    public function hydrate(string $compiledHtml, array $context = [], array $dynamicSlots = []): string
    {
        if ($compiledHtml === '') {
            return '';
        }

        /** @var array<string, string> $slots */
        $slots = $this->hooks->applyFilters('builder.render.slots', [], $context, $dynamicSlots);

        if ($this->extensions !== null) {
            foreach ($this->extensions->all('template_slots') as $slotKey => $entry) {
                $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
                if (is_callable($def)) {
                    $rendered = $def($context, $dynamicSlots[$slotKey] ?? []);
                    if (is_string($rendered)) {
                        $slots[$slotKey] = $rendered;
                    }
                } elseif (is_string($def)) {
                    $slots[$slotKey] = $def;
                }
            }
        }

        $hydrated = (string) preg_replace_callback(
            '/<!--\s*@novera:slot:([a-zA-Z0-9_\-\.:]+)\s*-->/',
            function (array $matches) use ($slots, $context, $dynamicSlots): string {
                $slotId = $matches[1];
                $slotMeta = $dynamicSlots[$slotId] ?? [];
                $slotHtml = $slots[$slotId] ?? '';

                /** @var mixed $filtered */
                $filtered = $this->hooks->applyFilters('builder.render.slot', $slotHtml, $slotId, $slotMeta, $context);
                $result = is_string($filtered) ? $filtered : $slotHtml;

                /** @var mixed $named */
                $named = $this->hooks->applyFilters("builder.render.slot.{$slotId}", $result, $slotMeta, $context);

                return is_string($named) ? $named : $result;
            },
            $compiledHtml,
        );

        $hydrated = (string) preg_replace_callback(
            '/<div\b[^>]*data-nv-slot="([a-zA-Z0-9_\-\.:]+)"[^>]*>(.*?)<\/div>/s',
            function (array $matches) use ($slots, $context): string {
                $slotName = $matches[1];
                $fallbackHtml = $matches[2];
                $slotHtml = $slots[$slotName] ?? $fallbackHtml;

                /** @var mixed $filtered */
                $filtered = $this->hooks->applyFilters("builder.render.slot.{$slotName}", $slotHtml, $context);

                return is_string($filtered) ? $filtered : $slotHtml;
            },
            $hydrated,
        );

        /** @var mixed $layoutHtml */
        $layoutHtml = $this->hooks->applyFilters('builder.render.layout', $hydrated, $context);

        return is_string($layoutHtml) ? $layoutHtml : $hydrated;
    }
}
