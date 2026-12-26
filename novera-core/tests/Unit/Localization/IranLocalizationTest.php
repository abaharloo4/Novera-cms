<?php

declare(strict_types=1);

use App\Localization\Domain\IranianValidators;
use App\Localization\Domain\JalaliDate;
use App\Localization\Domain\PersianNormalizer;
use Carbon\CarbonImmutable;

it('normalizes Arabic characters, digits, and search keys identically', function (): void {
    expect(PersianNormalizer::normalize('كيف پول ۱۲۳'))->toBe('کیف پول 123');
    expect(PersianNormalizer::forSearch('کیف‌پول'))
        ->toBe(PersianNormalizer::forSearch('كيف پول'))
        ->toBe(PersianNormalizer::forSearch('کیفپول'));
});

it('normalizes Iranian mobile formats into 09xxxxxxxxx', function (): void {
    expect(IranianValidators::normalizeMobile('۰۹۱۲ ۳۴۵ ۶۷۸۹'))->toBe('09123456789');
    expect(IranianValidators::normalizeMobile('+989123456789'))->toBe('09123456789');
    expect(IranianValidators::normalizeMobile('0098-912-345-6789'))->toBe('09123456789');
    expect(IranianValidators::normalizeMobile('9123456789'))->toBe('09123456789');
    expect(IranianValidators::normalizeMobile('12345'))->toBeNull();
});

it('validates Iranian national IDs, postal codes, and Sheba numbers', function (): void {
    expect(IranianValidators::isValidNationalId('0013520849'))->toBeTrue();
    expect(IranianValidators::isValidNationalId('1111111111'))->toBeFalse();
    expect(IranianValidators::isValidNationalId('0013520840'))->toBeFalse();

    expect(IranianValidators::isValidPostalCode('13145-13841'))->toBeTrue();
    expect(IranianValidators::isValidPostalCode('0000000000'))->toBeFalse();

    expect(IranianValidators::isValidSheba('IR820540102680020817909002'))->toBeTrue();
    expect(IranianValidators::isValidSheba('IR000540102680020817909002'))->toBeFalse();
});

it('converts accurately between UTC Gregorian and Asia/Tehran Jalali', function (): void {
    $nowruzUtc = CarbonImmutable::create(2025, 3, 21, 10, 0, 0, 'UTC');
    $jalali = JalaliDate::fromCarbon($nowruzUtc, 'Asia/Tehran');

    expect($jalali->format())->toBe('1404/01/01');
    expect($jalali->format(persianDigits: true))->toBe('۱۴۰۴/۰۱/۰۱');

    $roundTrip = $jalali->toUtcCarbon('Asia/Tehran');
    expect($roundTrip->toIso8601String())->toBe($nowruzUtc->toIso8601String());
});
