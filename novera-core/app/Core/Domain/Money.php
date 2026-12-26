<?php

declare(strict_types=1);

namespace App\Core\Domain;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final readonly class Money
{
    public function __construct(
        public int $amount,
        public string $currency = 'IRR',
    ) {
        if ($currency === '') {
            throw new InvalidArgumentException('Currency code cannot be empty.');
        }
    }

    public static function rial(int $amount): self
    {
        return new self($amount, 'IRR');
    }

    public static function zero(string $currency = 'IRR'): self
    {
        return new self(0, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multiplyByDecimal(string $multiplier, RoundingMode $roundingMode = RoundingMode::HalfUp): self
    {
        $result = BigDecimal::of($this->amount)
            ->multipliedBy(BigDecimal::of($multiplier))
            ->toScale(0, $roundingMode)
            ->toBigInteger()
            ->toInt();

        return new self($result, $this->currency);
    }

    /**
     * Deterministic allocation preserving the exact total without losing remainders.
     *
     * @param  non-empty-list<int>  $ratios
     * @return list<self>
     */
    public function allocate(array $ratios): array
    {
        $totalRatio = array_sum($ratios);

        if ($totalRatio <= 0) {
            throw new InvalidArgumentException('Allocation ratios must sum to a positive integer.');
        }

        $remainder = $this->amount;
        $results = [];

        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw new InvalidArgumentException('Allocation ratios cannot be negative.');
            }

            $share = intdiv($this->amount * $ratio, $totalRatio);
            $results[] = $share;
            $remainder -= $share;
        }

        $step = $remainder >= 0 ? 1 : -1;
        $remainingUnits = abs($remainder);

        for ($i = 0; $i < $remainingUnits; $i++) {
            $results[$i % count($results)] += $step;
        }

        return array_map(
            fn (int $share): self => new self($share, $this->currency),
            $results,
        );
    }

    public function toToman(): int
    {
        return intdiv($this->amount, 10);
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Currency mismatch: {$this->currency} vs {$other->currency}.");
        }
    }
}
