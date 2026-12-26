<?php

declare(strict_types=1);

namespace Novera\Commerce\Shipping;

use InvalidArgumentException;

final class FlatRateShipping implements ShippingMethodInterface
{
    public function __construct(
        private readonly int $costRial,
        private readonly ?int $freeAboveRial = null,
        private readonly string $id = 'flat_rate',
        private readonly string $label = 'ارسال ثابت',
    ) {
        if ($this->costRial < 0) {
            throw new InvalidArgumentException('Shipping cost cannot be negative.');
        }

        if ($this->freeAboveRial !== null && $this->freeAboveRial < 0) {
            throw new InvalidArgumentException('Free-shipping threshold cannot be negative.');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    public function label(): string
    {
        return $this->label;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function calculateCost(int $subtotalRial, array $context = []): int
    {
        if ($subtotalRial < 0) {
            throw new InvalidArgumentException('Subtotal cannot be negative.');
        }

        if ($this->freeAboveRial !== null && $subtotalRial >= $this->freeAboveRial) {
            return 0;
        }

        return $this->costRial;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function isAvailable(int $subtotalRial, array $context = []): bool
    {
        return $subtotalRial >= 0;
    }
}
