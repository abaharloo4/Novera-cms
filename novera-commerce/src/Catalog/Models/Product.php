<?php

declare(strict_types=1);

namespace Novera\Commerce\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Product extends Model
{
    use SoftDeletes;

    protected $table = 'commerce_products';

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'status',
        'price_rial',
        'compare_at_price_rial',
        'tax_rate',
        'media_json',
        'meta_json',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'category_id' => 'integer',
        'price_rial' => 'integer',
        'compare_at_price_rial' => 'integer',
        'media_json' => 'array',
        'meta_json' => 'array',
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
