<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Novera\Commerce\Catalog\Models\Product;
use Novera\Commerce\Catalog\Models\ProductVariant;

final class StockMovement extends Model
{
    public $timestamps = false;

    protected $table = 'commerce_stock_movements';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'variant_id',
        'sku',
        'type',
        'quantity',
        'reason',
        'reference_type',
        'reference_id',
        'expires_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'variant_id' => 'integer',
        'quantity' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
