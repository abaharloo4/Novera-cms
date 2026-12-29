<?php

declare(strict_types=1);

use Novera\Commerce\Catalog\VariantGenerator;
use Novera\Commerce\Inventory\StocktakeService;
use Novera\Commerce\Pricing\PriceBreakdownEngine;

it('generates cartesian product variations with unique SKUs from attribute sets', function (): void {
    $generator = new VariantGenerator;

    $variants = $generator->generate('SHIRT', [
        'color' => ['red', 'blue'],
        'size' => ['M', 'L', 'XL'],
    ]);

    expect($variants)->toHaveCount(6);
    expect($variants[0]['sku'])->toBe('SHIRT-RED-M');
    expect($variants[5]['sku'])->toBe('SHIRT-BLUE-XL');
    expect(count(array_unique(array_column($variants, 'sku'))))->toBe(6);
});

it('computes deterministic zero-float price breakdowns honoring exclusive coupons and tax', function (): void {
    $engine = new PriceBreakdownEngine;

    $breakdown = $engine->calculate(
        items: [
            ['sku' => 'A', 'unit_price' => 100000, 'qty' => 2],
            ['sku' => 'B', 'unit_price' => 50000, 'qty' => 1],
        ],
        discounts: [
            ['code' => 'VIP20', 'type' => 'percent', 'value' => 20, 'exclusive' => true, 'priority' => 100],
            ['code' => 'SAVE30K', 'type' => 'fixed', 'value' => 30000, 'exclusive' => true, 'priority' => 50],
        ],
        taxBasisPoints: 1000,
    );

    expect($breakdown['subtotal'])->toBe(250000);
    expect($breakdown['discount_total'])->toBe(50000);
    expect($breakdown['applied_discounts'])->toBe(['VIP20']);
    expect($breakdown['tax_total'])->toBe(20000);
    expect($breakdown['grand_total'])->toBe(220000);
});

it('computes stocktake variances and emits compensating append-only stock movements', function (): void {
    $service = new StocktakeService;

    $result = $service->reconcile([
        ['sku' => 'A', 'system_qty' => 10, 'counted_qty' => 8],
        ['sku' => 'B', 'system_qty' => 5, 'counted_qty' => 5],
        ['sku' => 'C', 'system_qty' => 2, 'counted_qty' => 6],
    ], actorId: 7);

    expect($result['movements'])->toHaveCount(2);
    expect($result['movements'][0])->toMatchArray(['sku' => 'A', 'delta' => -2, 'reason' => 'stocktake_adjustment', 'actor_id' => 7]);
    expect($result['movements'][1])->toMatchArray(['sku' => 'C', 'delta' => 4, 'reason' => 'stocktake_adjustment', 'actor_id' => 7]);
});
