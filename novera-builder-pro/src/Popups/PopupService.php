<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Popups;

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;

final class PopupService
{
    /** @var list<string> */
    private const array ALLOWED_TRIGGERS = ['on_load', 'on_scroll', 'on_scroll_to_element', 'exit_intent', 'on_click', 'inactivity'];

    public function __construct(
        private readonly DisplayConditionEvaluator $conditions,
    ) {}

    /**
     * Decide whether a popup should be emitted based on display conditions and frequency caps.
     *
     * @param  array<string, mixed>  $popup
     * @param  array<string, mixed>  $context
     */
    public function shouldEmit(array $popup, array $context, int $shownCount = 0): bool
    {
        /** @var array<string, mixed> $frequency */
        $frequency = is_array($popup['frequency'] ?? null) ? $popup['frequency'] : [];
        $maxShows = is_numeric($frequency['max_shows'] ?? null) ? (int) $frequency['max_shows'] : 0;

        if ($maxShows > 0 && $shownCount >= $maxShows) {
            return false;
        }

        /** @var array<string, mixed> $rules */
        $rules = is_array($popup['conditions'] ?? null) ? $popup['conditions'] : [];

        return $this->conditions->shouldRender($rules, $context);
    }

    /**
     * Render accessible popup wrapper markup carrying trigger and cooldown metadata.
     *
     * @param  array<string, mixed>  $popup
     */
    public function renderMarkup(array $popup): string
    {
        $idRaw = is_scalar($popup['id'] ?? null) ? (string) $popup['id'] : 'popup';
        $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $idRaw) ?? 'popup';
        $title = htmlspecialchars(is_scalar($popup['title'] ?? null) ? (string) $popup['title'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = is_string($popup['html'] ?? null) ? $popup['html'] : '';

        /** @var array<string, mixed> $trigger */
        $trigger = is_array($popup['trigger'] ?? null) ? $popup['trigger'] : [];
        $triggerTypeRaw = is_string($trigger['type'] ?? null) ? $trigger['type'] : 'on_load';
        $triggerType = in_array($triggerTypeRaw, self::ALLOWED_TRIGGERS, true) ? $triggerTypeRaw : 'on_load';
        $triggerValue = is_scalar($trigger['value'] ?? null)
            ? htmlspecialchars((string) $trigger['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            : '';

        /** @var array<string, mixed> $frequency */
        $frequency = is_array($popup['frequency'] ?? null) ? $popup['frequency'] : [];
        $cooldownHours = is_numeric($frequency['cooldown_hours'] ?? null) ? max(0, (int) $frequency['cooldown_hours']) : 0;
        $positionRaw = is_string($popup['position'] ?? null) ? strtolower($popup['position']) : 'center';
        $position = in_array($positionRaw, ['center', 'top', 'bottom', 'start', 'end'], true) ? $positionRaw : 'center';

        return sprintf(
            '<div class="nb-popup" role="dialog" aria-modal="true" aria-label="%s" data-nv-popup="%s" data-trigger-type="%s" data-trigger-value="%s" data-cooldown-hours="%d" data-position="%s" data-focus-trap="true" data-close-on-esc="true" hidden><button type="button" class="nb-popup-close" data-nv-popup-close aria-label="بستن">×</button><div class="nb-popup-body">%s</div></div>',
            $title,
            $id,
            $triggerType,
            $triggerValue,
            $cooldownHours,
            $position,
            $body,
        );
    }
}
