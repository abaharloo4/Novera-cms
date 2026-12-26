<?php

declare(strict_types=1);

use App\Core\Domain\Money;

it('performs exact integer arithmetic in Rial without floats', function (): void {
    $a = Money::rial(1_500_000);
    $b = Money::rial(250_000);

    expect($a->add($b)->amount)->toBe(1_750_000);
    expect($a->subtract($b)->amount)->toBe(1_250_000);
    expect($a->toToman())->toBe(150_000);
});

it('multiplies using fixed-scale decimal rates', function (): void {
    $price = Money::rial(1_000_000);
    $tax = $price->multiplyByDecimal('0.09');

    expect($tax->amount)->toBe(90_000);
    expect($tax->currency)->toBe('IRR');
});

it('allocates amounts deterministically without losing remainders', function (): void {
    $total = Money::rial(100);
    $shares = $total->allocate([1, 1, 1]);

    expect(array_map(static fn (Money $m): int => $m->amount, $shares))->toBe([34, 33, 33]);
    expect(array_sum(array_map(static fn (Money $m): int => $m->amount, $shares)))->toBe(100);
});

it('rejects currency mismatch', function (): void {
    Money::rial(100)->add(new Money(100, 'USD'));
})->throws(InvalidArgumentException::class);
