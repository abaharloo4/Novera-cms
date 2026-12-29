<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders;

final class InvoiceSequenceGenerator
{
    public function __construct(
        private readonly string $prefix = 'INV-',
        private readonly int $padLength = 6,
    ) {}

    public function next(int $lastSequence): string
    {
        $nextNumber = max(0, $lastSequence) + 1;

        return $this->prefix.str_pad((string) $nextNumber, $this->padLength, '0', STR_PAD_LEFT);
    }
}
