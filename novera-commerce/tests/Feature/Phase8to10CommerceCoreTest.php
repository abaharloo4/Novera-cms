<?php

declare(strict_types=1);

use Novera\Commerce\Orders\InvoiceSequenceGenerator;
use Novera\Commerce\Orders\OrderStateMachine;
use Novera\Commerce\Payments\WalletLedgerService;
use Novera\Commerce\Shipping\ZoneRateCalculator;

it('enforces valid order state machine transitions and rejects invalid jumps (Phase 8)', function (): void {
    $sm = new OrderStateMachine;

    expect($sm->canTransition('order', 'pending_payment', 'processing'))->toBeTrue();
    expect($sm->canTransition('order', 'processing', 'ready_to_ship'))->toBeTrue();
    expect($sm->canTransition('order', 'completed', 'pending_payment'))->toBeFalse();
    expect($sm->canTransition('payment', 'unpaid', 'paid'))->toBeTrue();
    expect($sm->canTransition('payment', 'paid', 'unpaid'))->toBeFalse();
    expect($sm->canTransition('fulfillment', 'unfulfilled', 'partially_fulfilled'))->toBeTrue();

    expect(fn () => OrderStateMachine::assertTransition('order', 'completed', 'pending_payment'))
        ->toThrow(InvalidArgumentException::class);

    $seq = new InvoiceSequenceGenerator('INV-1405-');
    expect($seq->next(0))->toBe('INV-1405-000001');
    expect($seq->next(41))->toBe('INV-1405-000042');
});

it('maintains append-only wallet ledger preventing negative balances and rebuilding balance (Phase 9)', function (): void {
    $wallet = new WalletLedgerService;
    $ledger = [];

    $ledger = $wallet->credit($ledger, 500000, 'charge', 'PAY-1');
    $ledger = $wallet->debit($ledger, 200000, 'order_payment', 'ORD-10');

    expect($wallet->balance($ledger))->toBe(300000);
    expect($ledger)->toHaveCount(2);
    expect($ledger[1]['balance_after'])->toBe(300000);

    expect(fn () => $wallet->debit($ledger, 400000, 'order_payment', 'ORD-11'))
        ->toThrow(DomainException::class);
});

it('calculates shipping rates by zone priority, weight, and free-shipping threshold (Phase 10)', function (): void {
    $calc = new ZoneRateCalculator;

    $zones = [
        ['id' => 'tehran', 'priority' => 50, 'provinces' => ['تهران'], 'base_rate' => 45000, 'per_kg' => 10000, 'free_over' => 2000000],
        ['id' => 'iran', 'priority' => 10, 'provinces' => ['*'], 'base_rate' => 65000, 'per_kg' => 15000, 'free_over' => 3000000],
    ];

    $tehran = $calc->calculate($zones, 'تهران', weightKg: 2, orderSubtotal: 500000);
    expect($tehran)->toBe(['zone_id' => 'tehran', 'cost' => 65000, 'is_free' => false]);

    $freeTehran = $calc->calculate($zones, 'تهران', weightKg: 2, orderSubtotal: 2500000);
    expect($freeTehran)->toBe(['zone_id' => 'tehran', 'cost' => 0, 'is_free' => true]);

    $shiraz = $calc->calculate($zones, 'فارس', weightKg: 1, orderSubtotal: 500000);
    expect($shiraz)->toBe(['zone_id' => 'iran', 'cost' => 80000, 'is_free' => false]);
});
