<?php

declare(strict_types=1);

namespace Novera\Commerce\Shipping;

use InvalidArgumentException;

final class FreeShipping implements ShippingMethodInterface
{
    public function __construct(
        private readonly ?int $minimumOrderRial = null,
        private readonly string $id = 'free_shipping',
        private readonly string $label = 'ارسال رایگان',
    ) {
        if ($this->minimumOrderRial !== null && $this->minimumOrderRial < 0) {
            throw new InvalidArgumentException('Minimum order threshold cannot be negative.');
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

        return 0;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function isAvailable(int $subtotalRial, array $context = []): bool
    {
        if ($subtotalRial < 0) {
            throw new InvalidArgumentException('Subtotal cannot be negative.');
        }

        if ($this->minimumOrderRial === null) {
            return true;
        }

        return $subtotalRial >= $this->minimumOrderRial;
    }
}
