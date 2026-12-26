<?php

declare(strict_types=1);

namespace Novera\Commerce\Shipping;

interface ShippingMethodInterface
{
    public function id(): string;

    public function label(): string;

    /**
     * @param  array<string, mixed>  $context
     */
    public function calculateCost(int $subtotalRial, array $context = []): int;

    /**
     * @param  array<string, mixed>  $context
     */
    public function isAvailable(int $subtotalRial, array $context = []): bool;
}
