<?php

declare(strict_types=1);

use Novera\Commerce\Cart\CartMergeService;

it('merges guest cart into user cart summing quantities and capping at available stock', function (): void {
    $service = new CartMergeService;

    $guest = [
        ['sku' => 'A', 'qty' => 3],
        ['sku' => 'B', 'qty' => 2],
    ];
    $user = [
        ['sku' => 'A', 'qty' => 4],
        ['sku' => 'C', 'qty' => 1],
    ];
    $stock = ['A' => 5, 'B' => 10, 'C' => 1, 'D' => 0];

    $merged = $service->merge($guest, $user, $stock);
    expect($merged['items'])->toBe([
        ['sku' => 'A', 'qty' => 5],
        ['sku' => 'C', 'qty' => 1],
        ['sku' => 'B', 'qty' => 2],
    ]);
    expect($merged['capped'])->toBe(['A']);
});

it('drops out-of-stock items and flags them during cart merge', function (): void {
    $service = new CartMergeService;

    $merged = $service->merge(
        guestItems: [['sku' => 'OUT', 'qty' => 2]],
        userItems: [['sku' => 'OK', 'qty' => 1]],
        availableStock: ['OUT' => 0, 'OK' => 5],
    );

    expect($merged['items'])->toBe([['sku' => 'OK', 'qty' => 1]]);
    expect($merged['removed'])->toBe(['OUT']);
});
