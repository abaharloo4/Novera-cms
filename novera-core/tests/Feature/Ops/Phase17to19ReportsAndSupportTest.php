<?php

declare(strict_types=1);

use App\Operations\BulkActionRunner;
use App\Reports\ReportAggregator;
use App\Support\SupportTicketService;

it('aggregates net sales KPIs and exports UTF-8 BOM CSV safe for Excel (Phase 17)', function (): void {
    $agg = new ReportAggregator;

    $kpi = $agg->summarize([
        ['status' => 'paid', 'total' => 500000, 'refunded' => 100000],
        ['status' => 'paid', 'total' => 300000, 'refunded' => 0],
        ['status' => 'cancelled', 'total' => 999999, 'refunded' => 0],
    ]);

    expect($kpi)->toBe([
        'orders_count' => 2,
        'gross_sales' => 800000,
        'refund_total' => 100000,
        'net_sales' => 700000,
        'aov' => 400000,
    ]);

    $csv = $agg->toExcelCsv(['title', 'total'], [['title' => 'سفارش اول', 'total' => '500000']]);
    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($csv)->toContain('سفارش اول');
});

it('tracks support ticket status and SLA breaches cleanly (Phase 18)', function (): void {
    $service = new SupportTicketService;
    $now = 1_700_000_000;

    $ticket = $service->open('مشکل در پرداخت', priority: 'high', createdAt: $now, slaHours: 4);
    expect($ticket['status'])->toBe('open');
    expect($service->isSlaBreached($ticket, $now + 3600 * 5))->toBeTrue();
    expect($service->isSlaBreached($ticket, $now + 3600 * 2))->toBeFalse();
});

it('executes bulk actions tolerating partial item failures with per-record report (Phase 19)', function (): void {
    $runner = new BulkActionRunner;

    $result = $runner->run([1, 2, 3, 4], static function (int $id): void {
        if ($id === 3) {
            throw new RuntimeException('Locked order');
        }
    });

    expect($result['succeeded'])->toBe([1, 2, 4]);
    expect($result['failed'])->toHaveCount(1);
    expect($result['failed'][0]['id'])->toBe(3);
    expect($result['failed'][0]['error'])->toBe('Locked order');
});
