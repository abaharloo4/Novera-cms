<?php

declare(strict_types=1);

namespace Novera\Commerce\Cart;

final class CartMergeService
{
    /**
     * Merge guest cart items into a user cart, summing quantities and capping/removing by live stock.
     *
     * @param  list<array{sku: string, qty: int}>  $guestItems
     * @param  list<array{sku: string, qty: int}>  $userItems
     * @param  array<string, int>  $availableStock
     * @return array{items: list<array{sku: string, qty: int}>, capped: list<string>, removed: list<string>}
     */
    public function merge(array $guestItems, array $userItems, array $availableStock): array
    {
        /** @var array<string, int> $totals */
        $totals = [];

        foreach ($userItems as $item) {
            $totals[$item['sku']] = ($totals[$item['sku']] ?? 0) + max(0, $item['qty']);
        }
        foreach ($guestItems as $item) {
            $totals[$item['sku']] = ($totals[$item['sku']] ?? 0) + max(0, $item['qty']);
        }

        $items = [];
        $capped = [];
        $removed = [];

        foreach ($totals as $sku => $qty) {
            $stock = $availableStock[$sku] ?? 0;
            if ($stock <= 0 || $qty <= 0) {
                $removed[] = $sku;

                continue;
            }

            if ($qty > $stock) {
                $items[] = ['sku' => $sku, 'qty' => $stock];
                $capped[] = $sku;
            } else {
                $items[] = ['sku' => $sku, 'qty' => $qty];
            }
        }

        return [
            'items' => $items,
            'capped' => $capped,
            'removed' => $removed,
        ];
    }
}
