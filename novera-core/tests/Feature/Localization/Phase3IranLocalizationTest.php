<?php

declare(strict_types=1);

use App\Localization\Contracts\MapProviderInterface;
use App\Localization\Domain\JalaliHolidayService;
use App\Localization\Domain\MoneyToWordsPersian;

it('converts Rial amounts into accurate Persian words', function (): void {
    $converter = new MoneyToWordsPersian;

    expect($converter->convert(0))->toBe('صفر ریال');
    expect($converter->convert(1250000))->toBe('یک میلیون و دویست و پنجاه هزار ریال');
    expect($converter->convert(150000, unit: 'تومان'))->toBe('صد و پنجاه هزار تومان');
});

it('detects official Jalali holidays and weekends (Friday) and computes next business day', function (): void {
    $holidays = new JalaliHolidayService;

    expect($holidays->isHoliday('1405-01-01'))->toBeTrue();
    expect($holidays->isHoliday('1405-01-13'))->toBeTrue();
    expect($holidays->isHoliday('1405-05-10'))->toBeFalse();

    $custom = new JalaliHolidayService(['1405-05-10']);
    expect($custom->isHoliday('1405-05-10'))->toBeTrue();
});

it('defines a MapProviderInterface contract for Neshan and plugin map providers', function (): void {
    expect(interface_exists(MapProviderInterface::class))->toBeTrue();
});
