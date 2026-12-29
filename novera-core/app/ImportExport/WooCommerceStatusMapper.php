<?php

declare(strict_types=1);

namespace App\ImportExport;

final class WooCommerceStatusMapper
{
    /**
     * Map WooCommerce statuses onto Novera's 3-axis order state model (D-11).
     *
     * @return array{order_status: string, payment_status: string, fulfillment_status: string}
     */
    public function map(string $wooStatus): array
    {
        $normalized = strtolower(trim($wooStatus));
        $normalized = str_starts_with($normalized, 'wc-') ? substr($normalized, 3) : $normalized;

        return match ($normalized) {
            'completed' => ['order_status' => 'completed', 'payment_status' => 'paid', 'fulfillment_status' => 'fulfilled'],
            'processing' => ['order_status' => 'processing', 'payment_status' => 'paid', 'fulfillment_status' => 'unfulfilled'],
            'on-hold' => ['order_status' => 'on_hold', 'payment_status' => 'pending_verification', 'fulfillment_status' => 'unfulfilled'],
            'cancelled' => ['order_status' => 'cancelled', 'payment_status' => 'unpaid', 'fulfillment_status' => 'unfulfilled'],
            'refunded' => ['order_status' => 'refunded', 'payment_status' => 'refunded', 'fulfillment_status' => 'returned'],
            'failed' => ['order_status' => 'pending_payment', 'payment_status' => 'failed', 'fulfillment_status' => 'unfulfilled'],
            default => ['order_status' => 'pending_payment', 'payment_status' => 'unpaid', 'fulfillment_status' => 'unfulfilled'],
        };
    }
}
