<?php

declare(strict_types=1);

use App\ImportExport\ChunkedImporterService;
use App\ImportExport\WooCommerceStatusMapper;
use App\Localization\Contracts\TaxAuthorityProviderInterface;

it('processes import rows in resumable idempotent chunks collecting per-row errors (Phase 23)', function (): void {
    $importer = new ChunkedImporterService;
    $seen = [];

    $rows = [
        ['sku' => 'A', 'title' => 'اول'],
        ['sku' => '', 'title' => 'بدون کد'],
        ['sku' => 'B', 'title' => 'دوم'],
        ['sku' => 'A', 'title' => 'آپدیت اول'],
    ];

    $report = $importer->process($rows, keyField: 'sku', handler: static function (array $row, string $mode) use (&$seen): void {
        if (trim((string) ($row['sku'] ?? '')) === '') {
            throw new InvalidArgumentException('SKU is required');
        }
        $seen[] = "{$mode}:{$row['sku']}";
    }, chunkSize: 2);

    expect($report['created'])->toBe(2);
    expect($report['updated'])->toBe(1);
    expect($report['errors'])->toHaveCount(1);
    expect($report['errors'][0]['row'])->toBe(2);
    expect($seen)->toBe(['create:A', 'create:B', 'update:A']);
});

it('maps WooCommerce statuses cleanly to Novera 3-axis statuses (Phase 24)', function (): void {
    $mapper = new WooCommerceStatusMapper;

    expect($mapper->map('wc-completed'))->toBe([
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'fulfillment_status' => 'fulfilled',
    ]);
    expect($mapper->map('wc-pending'))->toBe([
        'order_status' => 'pending_payment',
        'payment_status' => 'unpaid',
        'fulfillment_status' => 'unfulfilled',
    ]);
    expect($mapper->map('wc-refunded'))->toBe([
        'order_status' => 'refunded',
        'payment_status' => 'refunded',
        'fulfillment_status' => 'returned',
    ]);
});

it('defines TaxAuthorityProviderInterface contract for Moadian integration (Phase 25)', function (): void {
    expect(interface_exists(TaxAuthorityProviderInterface::class))->toBeTrue();
});
