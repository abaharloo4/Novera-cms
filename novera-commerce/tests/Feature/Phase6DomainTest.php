<?php

declare(strict_types=1);

use Novera\Commerce\Payments\Gateways\CardToCardGateway;
use Novera\Commerce\Payments\Gateways\ZarinpalGateway;
use Novera\Commerce\Pricing\PricingEngine;
use Novera\Commerce\Shipping\FlatRateShipping;
use Novera\Commerce\Shipping\FreeShipping;

it('rejects percent discounts outside 0..100 in PricingEngine', function (string $invalidPercent): void {
    $engine = new PricingEngine;

    expect(fn () => $engine->calculate(
        items: [['sku' => 'ITEM-1', 'unit_price' => 1_000_000, 'quantity' => 1]],
        discounts: [['code' => 'BAD', 'type' => 'percent', 'value' => $invalidPercent, 'priority' => 1]],
    ))->toThrow(InvalidArgumentException::class);
})->with(['100.01', '150', '-0.01', '-10', 'not-a-number']);

it('rejects tax rates outside 0..1 in PricingEngine', function (string $invalidTaxRate): void {
    $engine = new PricingEngine;

    expect(fn () => $engine->calculate(
        items: [['sku' => 'ITEM-1', 'unit_price' => 1_000_000, 'quantity' => 1, 'tax_rate' => $invalidTaxRate]],
    ))->toThrow(InvalidArgumentException::class);
})->with(['1.01', '9', '-0.01', '-0.09', 'invalid']);

it('verifies Zarinpal strictly and rejects amount mismatches even when callback Status is OK', function (): void {
    $calls = [];
    $gateway = new ZarinpalGateway(
        merchantId: 'test-merchant-id',
        sandbox: true,
        httpPost: static function (string $url, array $payload) use (&$calls): array {
            $calls[] = ['url' => $url, 'payload' => $payload];

            if (str_ends_with($url, '/request.json')) {
                return ['data' => ['code' => 100, 'authority' => 'A00000000000000000000000000123456789']];
            }

            return ['data' => ['code' => 100, 'ref_id' => 987654, 'amount' => 500_000]];
        },
    );

    $created = $gateway->createPayment('ORD-1', 1_000_000, 'https://store.ir/callback');
    expect($created['authority'])->toBe('A00000000000000000000000000123456789');
    expect($created['redirect_url'])->toBe('https://sandbox.zarinpal.com/pg/StartPay/A00000000000000000000000000123456789');

    $mismatch = $gateway->verifyPayment($created['authority'], 1_000_000, ['Status' => 'OK']);
    expect($mismatch)->toBe(['verified' => false, 'ref_id' => null, 'amount_rial' => 500_000]);

    $matched = $gateway->verifyPayment($created['authority'], 500_000, ['Status' => 'OK']);
    expect($matched)->toBe(['verified' => true, 'ref_id' => '987654', 'amount_rial' => 500_000]);

    expect($calls)->toHaveCount(3);
    expect($calls[1]['url'])->toBe('https://sandbox.zarinpal.com/pg/v4/payment/verify.json');
});

it('creates a CTC reference and never auto-verifies CardToCardGateway payments', function (): void {
    $gateway = new CardToCardGateway('6037-9975-0000-0000', 'فروشگاه نورا', 'بانک ملی');

    $created = $gateway->createPayment('ORD-2', 2_500_000, 'https://store.ir/orders/2');
    expect($created['authority'])->toStartWith('CTC-');
    expect($created['redirect_url'])->toBe('https://store.ir/orders/2');

    $verification = $gateway->verifyPayment($created['authority'], 2_500_000, ['Status' => 'OK', 'ref_id' => 'FAKE']);
    expect($verification)->toBe(['verified' => false, 'ref_id' => null, 'amount_rial' => 0]);
});

it('calculates FlatRateShipping with optional free-shipping threshold', function (): void {
    $shipping = new FlatRateShipping(costRial: 450_000, freeAboveRial: 5_000_000);

    expect($shipping->calculateCost(4_999_999))->toBe(450_000);
    expect($shipping->calculateCost(5_000_000))->toBe(0);
    expect($shipping->calculateCost(9_000_000))->toBe(0);
    expect($shipping->isAvailable(1_000_000))->toBeTrue();
    expect(fn () => new FlatRateShipping(-1))->toThrow(InvalidArgumentException::class);
});

it('evaluates FreeShipping cost and optional minimum order threshold', function (): void {
    $alwaysFree = new FreeShipping;
    expect($alwaysFree->calculateCost(100_000))->toBe(0);
    expect($alwaysFree->isAvailable(0))->toBeTrue();

    $conditional = new FreeShipping(minimumOrderRial: 3_000_000);
    expect($conditional->calculateCost(1_000_000))->toBe(0);
    expect($conditional->isAvailable(2_999_999))->toBeFalse();
    expect($conditional->isAvailable(3_000_000))->toBeTrue();
});
