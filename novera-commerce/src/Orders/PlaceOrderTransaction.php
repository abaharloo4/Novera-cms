<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Novera\Commerce\Catalog\Models\ProductVariant;
use Novera\Commerce\Orders\Models\Order;
use Novera\Commerce\Orders\Models\OrderItem;
use Novera\Commerce\Orders\Models\Payment;
use Novera\Commerce\Orders\Models\StockMovement;
use Novera\Commerce\Pricing\PricingEngine;
use RuntimeException;

final class PlaceOrderTransaction
{
    public function __construct(
        private readonly InvoiceSequenceDbService $sequences,
        private readonly PricingEngine $pricing = new PricingEngine,
    ) {}

    /**
     * @param  array{
     *     customer_id?: int|null,
     *     customer_name?: string|null,
     *     customer_phone?: string|null,
     *     customer_email?: string|null,
     *     shipping_fee_rial?: int,
     *     shipping_method?: string|null,
     *     shipping_address?: array<string, mixed>|null,
     *     coupon_code?: string|null,
     *     discounts?: list<array{code: string, type: string, value: string, priority: int, exclusive?: bool, max_discount?: int|null}>,
     *     gateway: string,
     *     idempotency_key: string,
     *     jalali_year: int,
     *     notes?: string|null,
     *     items: list<array{variant_id: int, quantity: int}>
     * }  $payload
     */
    public function place(array $payload): Order
    {
        if ($payload['items'] === []) {
            throw new InvalidArgumentException('Order must contain at least one item.');
        }

        return DB::transaction(function () use ($payload): Order {
            $existingPayment = Payment::query()
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();

            if ($existingPayment !== null) {
                return Order::query()->with(['items', 'payments'])->findOrFail($existingPayment->order_id);
            }

            $pricingItems = [];
            $resolved = [];

            foreach ($payload['items'] as $requested) {
                $qty = (int) $requested['quantity'];
                if ($qty <= 0) {
                    throw new InvalidArgumentException('Item quantity must be positive.');
                }

                $variant = ProductVariant::query()
                    ->with('product')
                    ->whereKey($requested['variant_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $available = ((int) $variant->stock_quantity) - ((int) $variant->reserved_quantity);
                if ($available < $qty) {
                    throw new RuntimeException("Insufficient stock for SKU {$variant->sku}.");
                }

                $product = $variant->product;
                $taxRate = $product !== null ? (string) $product->tax_rate : '0';

                $pricingItems[] = [
                    'sku' => (string) $variant->sku,
                    'unit_price' => (int) $variant->price_rial,
                    'quantity' => $qty,
                    'tax_rate' => $taxRate,
                ];

                $resolved[] = [
                    'variant' => $variant,
                    'product_id' => $variant->product_id,
                    'title' => $product !== null ? (string) $product->name : (string) $variant->title,
                    'quantity' => $qty,
                    'unit_price_rial' => (int) $variant->price_rial,
                ];
            }

            $breakdown = $this->pricing->calculate(
                items: $pricingItems,
                discounts: $payload['discounts'] ?? [],
                shippingFee: (int) ($payload['shipping_fee_rial'] ?? 0),
            );

            $orderNumber = $this->sequences->next('INV', (int) $payload['jalali_year']);

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'customer_id' => $payload['customer_id'] ?? null,
                'customer_name' => $payload['customer_name'] ?? null,
                'customer_phone' => $payload['customer_phone'] ?? null,
                'customer_email' => $payload['customer_email'] ?? null,
                'order_status' => 'pending_payment',
                'payment_status' => 'unpaid',
                'fulfillment_status' => 'unfulfilled',
                'subtotal_rial' => $breakdown['subtotal'],
                'discount_rial' => $breakdown['discount_total'],
                'tax_rial' => $breakdown['tax_total'],
                'shipping_rial' => $breakdown['shipping_total'],
                'total_rial' => $breakdown['grand_total'],
                'shipping_method' => $payload['shipping_method'] ?? null,
                'shipping_address_json' => $payload['shipping_address'] ?? null,
                'coupon_code' => $payload['coupon_code'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($resolved as $idx => $entry) {
                $line = $breakdown['lines'][$idx];
                /** @var ProductVariant $variant */
                $variant = $entry['variant'];

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $entry['product_id'],
                    'variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'title' => $entry['title'],
                    'quantity' => $entry['quantity'],
                    'unit_price_rial' => $entry['unit_price_rial'],
                    'discount_rial' => $line['discount'],
                    'tax_rial' => $line['tax'],
                    'total_rial' => $line['final_total'],
                ]);

                $variant->reserved_quantity = ((int) $variant->reserved_quantity) + $entry['quantity'];
                $variant->save();

                StockMovement::query()->create([
                    'product_id' => $entry['product_id'],
                    'variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'type' => 'reserve',
                    'quantity' => $entry['quantity'],
                    'reference_type' => 'order',
                    'reference_id' => (string) $order->id,
                    'reason' => 'order_checkout',
                ]);
            }

            Payment::query()->create([
                'order_id' => $order->id,
                'gateway' => $payload['gateway'],
                'status' => 'pending',
                'amount_rial' => $breakdown['grand_total'],
                'idempotency_key' => $payload['idempotency_key'],
            ]);

            return $order->load(['items', 'payments']);
        });
    }
}
