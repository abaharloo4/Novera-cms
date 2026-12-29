<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Order extends Model
{
    protected $table = 'commerce_orders';

    /** @var list<string> */
    protected $fillable = [
        'order_number',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'order_status',
        'payment_status',
        'fulfillment_status',
        'gateway_ref',
        'subtotal_rial',
        'discount_rial',
        'tax_rial',
        'shipping_rial',
        'total_rial',
        'shipping_method',
        'shipping_address_json',
        'coupon_code',
        'notes',
        'meta_json',
        'paid_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'subtotal_rial' => 'integer',
        'discount_rial' => 'integer',
        'tax_rial' => 'integer',
        'shipping_rial' => 'integer',
        'total_rial' => 'integer',
        'shipping_address_json' => 'array',
        'meta_json' => 'array',
        'paid_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }
}
