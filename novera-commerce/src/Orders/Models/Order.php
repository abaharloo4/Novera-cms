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
        'user_id',
        'order_status',
        'payment_status',
        'fulfillment_status',
        'subtotal_rial',
        'discount_total_rial',
        'tax_total_rial',
        'shipping_total_rial',
        'grand_total_rial',
        'shipping_method',
        'shipping_address',
        'notes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id' => 'integer',
        'subtotal_rial' => 'integer',
        'discount_total_rial' => 'integer',
        'tax_total_rial' => 'integer',
        'shipping_total_rial' => 'integer',
        'grand_total_rial' => 'integer',
        'shipping_address' => 'array',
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
