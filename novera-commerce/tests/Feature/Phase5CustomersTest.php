<?php

declare(strict_types=1);

use Novera\Commerce\Customers\CustomerService;

it('normalizes Iranian mobile numbers consistently across formats', function (): void {
    $service = new CustomerService;

    expect($service->normalizeMobile('۰۹۱۲ ۳۴۵ ۶۷۸۹'))->toBe('09123456789');
    expect($service->normalizeMobile('+989123456789'))->toBe('09123456789');
    expect($service->normalizeMobile('00989123456789'))->toBe('09123456789');
    expect($service->normalizeMobile('9123456789'))->toBe('09123456789');
});

it('anonymizes customer personal data without deleting order references', function (): void {
    $service = new CustomerService;

    $customer = [
        'id' => 14,
        'name' => 'امیر بهارلو',
        'mobile' => '09123456789',
        'email' => 'amir@example.com',
        'addresses' => [['city' => 'تهران', 'line1' => 'خیابان ولیعصر']],
    ];

    $erased = $service->anonymize($customer);
    expect($erased['id'])->toBe(14);
    expect($erased['name'])->toBe('کاربر حذف‌شده');
    expect($erased['mobile'])->toBe('deleted_14');
    expect($erased['email'])->toBeNull();
    expect($erased['addresses'])->toBe([]);
    expect($erased['is_anonymized'])->toBeTrue();
});

it('merges duplicate customer records transferring orders and deduplicating addresses', function (): void {
    $service = new CustomerService;

    $primary = [
        'id' => 1,
        'mobile' => '09123456789',
        'orders' => [101, 102],
        'addresses' => ['تهران - ونک'],
    ];
    $duplicate = [
        'id' => 2,
        'mobile' => '09123456789',
        'orders' => [103],
        'addresses' => ['تهران - ونک', 'کرج - مهرشهر'],
    ];

    $merged = $service->merge($primary, $duplicate);
    expect($merged['id'])->toBe(1);
    expect($merged['orders'])->toBe([101, 102, 103]);
    expect($merged['addresses'])->toBe(['تهران - ونک', 'کرج - مهرشهر']);
    expect($merged['merged_ids'])->toBe([2]);
});
