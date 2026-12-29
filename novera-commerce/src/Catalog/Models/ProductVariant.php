<?php

declare(strict_types=1);

namespace Novera\Commerce\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Novera\Commerce\Orders\Models\StockMovement;

final class ProductVariant extends Model
{
    protected $table = 'commerce_product_variants';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'sku',
        'title',
        'price_rial',
        'compare_at_price_rial',
        'stock_quantity',
        'reserved_quantity',
        'attributes_json',
        'is_active',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'price_rial' => 'integer',
        'compare_at_price_rial' => 'integer',
        'stock_quantity' => 'integer',
        'reserved_quantity' => 'integer',
        'attributes_json' => 'array',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'variant_id');
    }
}
