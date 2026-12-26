<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Novera\Commerce\Catalog\Models\Product;
use Novera\Commerce\Catalog\Models\ProductVariant;

final class OrderItem extends Model
{
    protected $table = 'commerce_order_items';

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'sku',
        'title',
        'unit_price_rial',
        'quantity',
        'discount_rial',
        'tax_rial',
        'total_rial',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'variant_id' => 'integer',
        'unit_price_rial' => 'integer',
        'quantity' => 'integer',
        'discount_rial' => 'integer',
        'tax_rial' => 'integer',
        'total_rial' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
