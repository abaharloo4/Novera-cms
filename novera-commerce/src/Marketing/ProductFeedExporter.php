<?php

declare(strict_types=1);

namespace Novera\Commerce\Marketing;

final class ProductFeedExporter
{
    /**
     * @param  list<array{title: string, page_url: string, price: int, availability: string, published: bool}>  $products
     * @return list<array{title: string, page_url: string, price: int, availability: string}>
     */
    public function exportTorob(array $products): array
    {
        $items = [];
        foreach ($products as $p) {
            if (! $p['published']) {
                continue;
            }

            $items[] = [
                'title' => $p['title'],
                'page_url' => $p['page_url'],
                'price' => $p['price'],
                'availability' => $p['availability'],
            ];
        }

        return $items;
    }
}
