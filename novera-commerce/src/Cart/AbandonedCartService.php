<?php

declare(strict_types=1);

namespace Novera\Commerce\Cart;

final class AbandonedCartService
{
    /**
     * Return carts older than threshold that still have items and have not been reminded yet.
     *
     * @param  list<array{id: string, updated_at: int, reminded: bool, items_count: int}>  $carts
     * @return list<array{id: string, updated_at: int, reminded: bool, items_count: int}>
     */
    public function findEligible(array $carts, int $now, int $thresholdSeconds = 3600): array
    {
        return array_values(array_filter($carts, static function (array $cart) use ($now, $thresholdSeconds): bool {
            if ($cart['reminded'] || $cart['items_count'] <= 0) {
                return false;
            }

            return ($now - $cart['updated_at']) >= $thresholdSeconds;
        }));
    }
}
