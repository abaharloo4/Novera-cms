<?php

declare(strict_types=1);

namespace Novera\Commerce\Shipping;

final class ZoneRateCalculator
{
    /**
     * @param  list<array{id: string, priority: int, provinces: list<string>, base_rate: int, per_kg: int, free_over?: int}>  $zones
     * @return array{zone_id: string, cost: int, is_free: bool}|null
     */
    public function calculate(array $zones, string $province, int $weightKg, int $orderSubtotal): ?array
    {
        $matched = array_values(array_filter($zones, static function (array $zone) use ($province): bool {
            return in_array($province, $zone['provinces'], true) || in_array('*', $zone['provinces'], true);
        }));

        if ($matched === []) {
            return null;
        }

        usort($matched, static fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);
        $best = $matched[0];

        $freeOver = $best['free_over'] ?? 0;
        if ($freeOver > 0 && $orderSubtotal >= $freeOver) {
            return ['zone_id' => $best['id'], 'cost' => 0, 'is_free' => true];
        }

        $cost = max(0, $best['base_rate']) + max(0, $weightKg) * max(0, $best['per_kg']);

        return ['zone_id' => $best['id'], 'cost' => $cost, 'is_free' => false];
    }
}
