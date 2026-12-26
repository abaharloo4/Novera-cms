<?php

declare(strict_types=1);

use Novera\Commerce\Inventory\InventoryLedger;
use Novera\Commerce\License\CommerceLicenseEnforcer;
use Novera\Commerce\Orders\OrderStateMachine;
use Novera\Commerce\Payments\WalletLedger;
use Novera\Commerce\Pricing\PricingEngine;
use Novera\LicenseGuard\LicenseGuard;
use Novera\LicenseGuard\LicenseStatus;

it('calculates exact Rial totals with exclusive discounts, VAT, and deterministic line sums', function (): void {
    $engine = new PricingEngine;

    $breakdown = $engine->calculate(
        items: [
            ['sku' => 'LAPTOP-1', 'unit_price' => 10_000_000, 'quantity' => 1, 'tax_rate' => '0.09'],
            ['sku' => 'MOUSE-1', 'unit_price' => 500_000, 'quantity' => 2, 'tax_rate' => '0.09'],
        ],
        discounts: [
            ['code' => 'VIP10', 'type' => 'percent', 'value' => '10', 'priority' => 1, 'exclusive' => true],
            ['code' => 'EXTRA', 'type' => 'fixed', 'value' => '500000', 'priority' => 2, 'exclusive' => false],
        ],
        shippingFee: 300_000,
    );

    expect($breakdown['subtotal'])->toBe(11_000_000);
    expect($breakdown['discount_total'])->toBe(1_100_000);
    expect($breakdown['applied_discounts'])->toHaveCount(1);
    expect($breakdown['tax_total'])->toBe(891_000);
    expect($breakdown['grand_total'])->toBe(11_091_000);

    $lineSum = array_sum(array_map(static fn (array $l): int => $l['final_total'], $breakdown['lines']));
    expect($lineSum + $breakdown['shipping_total'])->toBe($breakdown['grand_total']);
});

it('prevents overselling via atomic reservations and releases expired holds', function (): void {
    $ledger = new InventoryLedger;
    $now = 1_700_000_000;
    $ledger->stockIn('SKU-A', 5, 'initial', $now);

    $succeeded = 0;
    for ($i = 1; $i <= 10; $i++) {
        if ($ledger->reserve('SKU-A', "ORD-{$i}", 1, ttlSeconds: 600, now: $now)) {
            $succeeded++;
        }
    }

    expect($succeeded)->toBe(5);
    expect($ledger->available('SKU-A'))->toBe(0);

    $released = $ledger->releaseExpired($now + 700);
    expect($released)->toBe(5);
    expect($ledger->available('SKU-A'))->toBe(5);
});

it('enforces the 3-axis Order State Machine and rejects illegal transitions', function (): void {
    OrderStateMachine::assertTransition('order', 'pending_payment', 'processing');
    OrderStateMachine::assertTransition('payment', 'unpaid', 'paid');
    OrderStateMachine::assertTransition('fulfillment', 'unfulfilled', 'partially_fulfilled');

    expect(fn () => OrderStateMachine::assertTransition('order', 'completed', 'pending_payment'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => OrderStateMachine::assertTransition('payment', 'refunded', 'paid'))
        ->toThrow(InvalidArgumentException::class);
});

it('maintains append-only wallet ledger and forbids negative balances', function (): void {
    $wallet = new WalletLedger;

    expect($wallet->credit('cust-1', 1_000_000, 'topup-1'))->toBe(1_000_000);
    expect($wallet->debit('cust-1', 400_000, 'order-1'))->toBe(600_000);
    expect($wallet->balance('cust-1'))->toBe(600_000);

    expect(fn () => $wallet->debit('cust-1', 700_000, 'order-2'))
        ->toThrow(RuntimeException::class);
    expect($wallet->balance('cust-1'))->toBe(600_000);
});

it('enforces independent Commerce license verification', function (): void {
    $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
    $cnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
    if (is_file($cnf)) {
        $opts['config'] = $cnf;
    }
    $res = openssl_pkey_new($opts);
    $priv = '';
    openssl_pkey_export($res, $priv, null, $opts);
    $pub = openssl_pkey_get_details($res)['key'];

    $payload = json_encode([
        'domain' => 'store.ir',
        'entitlements' => ['commerce'],
        'expires_at' => time() + 86400,
        'grace_until' => time() + 86400 * 14,
        'key_id' => 'k1',
    ], JSON_THROW_ON_ERROR);

    $sig = '';
    openssl_sign($payload, $sig, $priv, OPENSSL_ALGO_SHA256);

    $enforcer = new CommerceLicenseEnforcer(new LicenseGuard(['k1' => ['key' => $pub, 'algo' => 'ecdsa-p256-sha256']]));
    expect($enforcer->evaluate($payload, base64_encode($sig), 'k1', 'store.ir'))->toBe(LicenseStatus::Valid);
    expect($enforcer->evaluate($payload, base64_encode($sig), 'k1', 'pirate.ir'))->toBe(LicenseStatus::InvalidTampered);
});
