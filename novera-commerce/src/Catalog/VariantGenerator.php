<?php

declare(strict_types=1);

namespace Novera\Commerce\Catalog;

final class VariantGenerator
{
    /**
     * Build cartesian product of attributes into variation specs with unique uppercase SKUs.
     *
     * @param  array<string, list<string>>  $attributeMatrix
     * @return list<array{sku: string, attributes: array<string, string>}>
     */
    public function generate(string $baseSku, array $attributeMatrix): array
    {
        $combinations = [[]];

        foreach ($attributeMatrix as $attrName => $values) {
            if ($values === []) {
                continue;
            }
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($values as $value) {
                    $combo[$attrName] = $value;
                    $next[] = $combo;
                }
            }
            $combinations = $next;
        }

        $variants = [];
        $safeBase = strtoupper(preg_replace('/[^a-zA-Z0-9_\-]/', '', $baseSku) ?? 'ITEM');

        foreach ($combinations as $combo) {
            $parts = [$safeBase];
            foreach ($combo as $val) {
                $parts[] = strtoupper(preg_replace('/[^a-zA-Z0-9_\-]/', '', $val) ?? '');
            }
            $variants[] = [
                'sku' => implode('-', array_filter($parts, static fn (string $p): bool => $p !== '')),
                'attributes' => $combo,
            ];
        }

        return $variants;
    }
}
