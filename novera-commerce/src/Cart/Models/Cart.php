<?php

declare(strict_types=1);

namespace Novera\Commerce\Cart\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Cart extends Model
{
    protected $table = 'commerce_carts';

    /** @var list<string> */
    protected $fillable = [
        'session_id',
        'customer_id',
        'status',
        'currency',
        'coupon_code',
        'meta_json',
        'expires_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'meta_json' => 'array',
        'expires_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id');
    }
}
