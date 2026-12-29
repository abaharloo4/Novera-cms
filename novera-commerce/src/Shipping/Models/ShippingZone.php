<?php

declare(strict_types=1);

namespace Novera\Commerce\Shipping\Models;

use Illuminate\Database\Eloquent\Model;

final class ShippingZone extends Model
{
    protected $table = 'commerce_shipping_zones';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'provinces_json',
        'cities_json',
        'base_rate_rial',
        'free_shipping_threshold_rial',
        'is_active',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'provinces_json' => 'array',
        'cities_json' => 'array',
        'base_rate_rial' => 'integer',
        'free_shipping_threshold_rial' => 'integer',
        'is_active' => 'boolean',
    ];
}
