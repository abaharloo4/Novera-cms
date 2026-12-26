<?php

declare(strict_types=1);

namespace Novera\Commerce\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Product extends Model
{
    protected $table = 'commerce_products';

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price_rial',
        'compare_at_price_rial',
        'tax_rate',
        'stock_quantity',
        'is_active',
        'meta',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'category_id' => 'integer',
        'price_rial' => 'integer',
        'compare_at_price_rial' => 'integer',
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }
}
