<?php

declare(strict_types=1);

use Novera\Commerce\Cart\AbandonedCartService;
use Novera\Commerce\Orders\OrderFraudGuard;
use Novera\Commerce\Payments\CardToCardPaymentService;

it('evaluates blacklist and COD limit for new customers (Phase 11)', function (): void {
    $guard = new OrderFraudGuard(['09120000000'], maxNewCustomerCodRial: 5000000);

    expect($guard->evaluate('09120000000', 'online', 100000, isNewCustomer: true))
        ->toMatchArray(['allowed' => false, 'reason' => 'blacklisted']);

    expect($guard->evaluate('09121111111', 'cod', 7000000, isNewCustomer: true))
        ->toMatchArray(['allowed' => false, 'reason' => 'cod_limit_exceeded']);

    expect($guard->evaluate('09121111111', 'cod', 7000000, isNewCustomer: false))
        ->toMatchArray(['allowed' => true, 'reason' => null]);
});

it('tracks card-to-card receipt expiry and manual approval/rejection state (Phase 12)', function (): void {
    $service = new CardToCardPaymentService;

    $pending = $service->createReceipt('ORD-1', amount: 450000, trackingCode: 'TRK-991', ttlSeconds: 3600);
    expect($pending['status'])->toBe('pending_verification');

    $approved = $service->approve($pending, reviewerId: 3);
    expect($approved['status'])->toBe('paid');
    expect($approved['reviewed_by'])->toBe(3);

    $expired = $service->createReceipt('ORD-2', amount: 450000, trackingCode: 'TRK-992', ttlSeconds: -10);
    expect($service->isExpired($expired))->toBeTrue();
    expect(fn () => $service->approve($expired, reviewerId: 3))
        ->toThrow(DomainException::class);
});

it('identifies abandoned carts past threshold and prevents duplicate reminders (Phase 13)', function (): void {
    $service = new AbandonedCartService;
    $now = 1_700_000_000;

    $carts = [
        ['id' => 'c1', 'updated_at' => $now - 7200, 'reminded' => false, 'items_count' => 2],
        ['id' => 'c2', 'updated_at' => $now - 7200, 'reminded' => true, 'items_count' => 2],
        ['id' => 'c3', 'updated_at' => $now - 300, 'reminded' => false, 'items_count' => 1],
        ['id' => 'c4', 'updated_at' => $now - 7200, 'reminded' => false, 'items_count' => 0],
    ];

    $eligible = $service->findEligible($carts, now: $now, thresholdSeconds: 3600);
    expect(array_column($eligible, 'id'))->toBe(['c1']);
});
