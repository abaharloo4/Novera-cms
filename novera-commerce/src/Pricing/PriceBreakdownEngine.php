<?php

declare(strict_types=1);

namespace Novera\Commerce\Pricing;

final class PriceBreakdownEngine
{
    /**
     * Deterministic zero-float pricing breakdown (all amounts are integer Rials).
     *
     * @param  list<array{sku: string, unit_price: int, qty: int}>  $items
     * @param  list<array{code: string, type: string, value: int, exclusive?: bool, priority?: int}>  $discounts
     * @return array{subtotal: int, discount_total: int, applied_discounts: list<string>, tax_total: int, grand_total: int}
     */
    public function calculate(array $items, array $discounts = [], int $taxBasisPoints = 0, int $shippingFee = 0): array
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $qty = max(0, $item['qty']);
            $unit = max(0, $item['unit_price']);
            $subtotal += $unit * $qty;
        }

        usort($discounts, static fn (array $a, array $b): int => ($b['priority'] ?? 0) <=> ($a['priority'] ?? 0));

        $discountTotal = 0;
        $applied = [];
        $exclusiveApplied = false;

        foreach ($discounts as $discount) {
            $isExclusive = (bool) ($discount['exclusive'] ?? false);
            if ($exclusiveApplied || ($isExclusive && $applied !== [])) {
                continue;
            }

            $remaining = max(0, $subtotal - $discountTotal);
            if ($remaining === 0) {
                break;
            }

            $amount = $discount['type'] === 'percent'
                ? intdiv($remaining * max(0, min(100, $discount['value'])), 100)
                : max(0, $discount['value']);

            $capped = min($remaining, $amount);
            if ($capped > 0) {
                $discountTotal += $capped;
                $applied[] = $discount['code'];
                if ($isExclusive) {
                    $exclusiveApplied = true;
                }
            }
        }

        $taxable = max(0, $subtotal - $discountTotal);
        $taxTotal = $taxBasisPoints > 0 ? intdiv($taxable * $taxBasisPoints, 10000) : 0;
        $grandTotal = $taxable + $taxTotal + max(0, $shippingFee);

        return [
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'applied_discounts' => $applied,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
        ];
    }
}
