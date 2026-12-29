<?php

declare(strict_types=1);

use Novera\Commerce\Marketing\AffiliateCommissionService;
use Novera\Commerce\Marketing\CustomerSegmentService;
use Novera\Commerce\Marketing\ProductFeedExporter;

it('evaluates rule-based customer segments and respects marketing consent (Phase 14)', function (): void {
    $service = new CustomerSegmentService;

    $customers = [
        ['id' => 1, 'city' => 'تهران', 'total_spent' => 5000000, 'marketing_consent' => true],
        ['id' => 2, 'city' => 'تهران', 'total_spent' => 5000000, 'marketing_consent' => false],
        ['id' => 3, 'city' => 'شیراز', 'total_spent' => 2000000, 'marketing_consent' => true],
    ];

    $matched = $service->filter($customers, ['city' => 'تهران', 'min_spent' => 3000000, 'require_consent' => true]);
    expect(array_column($matched, 'id'))->toBe([1]);
});

it('calculates integer affiliate commissions and blocks self-referral fraud (Phase 15)', function (): void {
    $service = new AffiliateCommissionService;

    expect($service->calculate(affiliateCustomerId: 5, buyerCustomerId: 5, orderTotal: 1000000, percent: 10))
        ->toMatchArray(['eligible' => false, 'commission' => 0, 'reason' => 'self_referral']);

    expect($service->calculate(affiliateCustomerId: 5, buyerCustomerId: 9, orderTotal: 1000000, percent: 10))
        ->toMatchArray(['eligible' => true, 'commission' => 100000, 'reason' => null]);
});

it('exports Torob-compatible JSON product feeds skipping unpublished or out-of-stock items (Phase 16)', function (): void {
    $exporter = new ProductFeedExporter;

    $feed = $exporter->exportTorob([
        ['title' => 'گوشی A', 'page_url' => 'https://shop.ir/p/a', 'price' => 12000000, 'availability' => 'instock', 'published' => true],
        ['title' => 'مخفی', 'page_url' => 'https://shop.ir/p/b', 'price' => 1000000, 'availability' => 'instock', 'published' => false],
    ]);

    expect($feed)->toHaveCount(1);
    expect($feed[0])->toMatchArray(['title' => 'گوشی A', 'price' => 12000000, 'availability' => 'instock']);
});
