<?php

declare(strict_types=1);

namespace Novera\Commerce\Inventory;

final class StocktakeService
{
    /**
     * Produce compensating append-only Stock Movement entries for non-zero stocktake variances.
     *
     * @param  list<array{sku: string, system_qty: int, counted_qty: int}>  $counts
     * @return array{movements: list<array{sku: string, delta: int, reason: string, actor_id: int}>}
     */
    public function reconcile(array $counts, int $actorId): array
    {
        $movements = [];
        foreach ($counts as $row) {
            $delta = $row['counted_qty'] - $row['system_qty'];
            if ($delta === 0) {
                continue;
            }

            $movements[] = [
                'sku' => $row['sku'],
                'delta' => $delta,
                'reason' => 'stocktake_adjustment',
                'actor_id' => $actorId,
            ];
        }

        return ['movements' => $movements];
    }
}
