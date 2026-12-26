<?php

declare(strict_types=1);

namespace Novera\Commerce\Pricing;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Deterministic, zero-float Pricing Engine (all amounts in integer Rial).
 */
final class PricingEngine
{
    /**
     * @param  list<array{sku: string, unit_price: int, quantity: int, tax_rate?: string}>  $items
     * @param  list<array{code: string, type: string, value: string, priority: int, exclusive?: bool, max_discount?: int|null}>  $discounts
     * @return array{
     *     subtotal: int,
     *     discount_total: int,
     *     applied_discounts: list<array{code: string, amount: int}>,
     *     tax_total: int,
     *     shipping_total: int,
     *     grand_total: int,
     *     lines: list<array{sku: string, quantity: int, base_total: int, discount: int, tax: int, final_total: int}>
     * }
     */
    public function calculate(array $items, array $discounts = [], int $shippingFee = 0): array
    {
        $subtotal = 0;
        $lineBases = [];

        foreach ($items as $item) {
            $qty = max(1, $item['quantity']);
            $base = max(0, $item['unit_price']) * $qty;
            $taxRate = $this->parseTaxRate($item['tax_rate'] ?? '0');
            $subtotal += $base;
            $lineBases[] = [
                'sku' => $item['sku'],
                'quantity' => $qty,
                'base_total' => $base,
                'tax_rate' => $taxRate,
            ];
        }

        foreach ($discounts as $rule) {
            if ($rule['type'] === 'percent') {
                $this->parsePercentDiscount($rule['value']);
            }
        }

        usort($discounts, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        $remainingForDiscount = $subtotal;
        $discountTotal = 0;
        $appliedDiscounts = [];
        $exclusiveApplied = false;

        foreach ($discounts as $rule) {
            if ($exclusiveApplied) {
                break;
            }

            $isExclusive = (bool) ($rule['exclusive'] ?? false);
            if ($isExclusive && $appliedDiscounts !== []) {
                continue;
            }

            $rawDiscount = match ($rule['type']) {
                'percent' => BigDecimal::of($remainingForDiscount)
                    ->multipliedBy($this->parsePercentDiscount($rule['value']))
                    ->dividedBy(100, 0, RoundingMode::HalfUp)
                    ->toBigInteger()
                    ->toInt(),
                'fixed' => (int) $rule['value'],
                default => 0,
            };

            $maxCap = $rule['max_discount'] ?? null;
            if (is_int($maxCap)) {
                $rawDiscount = min($rawDiscount, $maxCap);
            }

            $applied = max(0, min($remainingForDiscount, $rawDiscount));
            if ($applied > 0) {
                $discountTotal += $applied;
                $remainingForDiscount -= $applied;
                $appliedDiscounts[] = ['code' => $rule['code'], 'amount' => $applied];

                if ($isExclusive) {
                    $exclusiveApplied = true;
                }
            }
        }

        $lines = [];
        $allocatedDiscount = 0;
        $taxTotal = 0;
        $lineCount = count($lineBases);

        foreach ($lineBases as $idx => $line) {
            if ($subtotal === 0) {
                $lineDiscount = 0;
            } elseif ($idx === $lineCount - 1) {
                $lineDiscount = $discountTotal - $allocatedDiscount;
            } else {
                $lineDiscount = intdiv($discountTotal * $line['base_total'], $subtotal);
            }

            $allocatedDiscount += $lineDiscount;
            $taxable = max(0, $line['base_total'] - $lineDiscount);

            $lineTax = BigDecimal::of($taxable)
                ->multipliedBy($line['tax_rate'])
                ->toScale(0, RoundingMode::HalfUp)
                ->toBigInteger()
                ->toInt();

            $taxTotal += $lineTax;

            $lines[] = [
                'sku' => $line['sku'],
                'quantity' => $line['quantity'],
                'base_total' => $line['base_total'],
                'discount' => $lineDiscount,
                'tax' => $lineTax,
                'final_total' => $taxable + $lineTax,
            ];
        }

        $safeShipping = max(0, $shippingFee);
        $grandTotal = ($subtotal - $discountTotal) + $taxTotal + $safeShipping;

        return [
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'applied_discounts' => $appliedDiscounts,
            'tax_total' => $taxTotal,
            'shipping_total' => $safeShipping,
            'grand_total' => $grandTotal,
            'lines' => $lines,
        ];
    }

    private function parsePercentDiscount(string $value): BigDecimal
    {
        try {
            $percent = BigDecimal::of($value);
        } catch (MathException $e) {
            throw new InvalidArgumentException("Invalid percent discount value: {$value}", previous: $e);
        }

        if ($percent->isLessThan(0) || $percent->isGreaterThan(100)) {
            throw new InvalidArgumentException("Percent discount must be between 0 and 100, got {$value}.");
        }

        return $percent;
    }

    private function parseTaxRate(string $value): BigDecimal
    {
        try {
            $rate = BigDecimal::of($value);
        } catch (MathException $e) {
            throw new InvalidArgumentException("Invalid tax rate value: {$value}", previous: $e);
        }

        if ($rate->isLessThan(0) || $rate->isGreaterThan(1)) {
            throw new InvalidArgumentException("Tax rate must be between 0 and 1, got {$value}.");
        }

        return $rate;
    }
}
