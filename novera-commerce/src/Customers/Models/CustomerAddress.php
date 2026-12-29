<?php

declare(strict_types=1);

namespace Novera\Commerce\Customers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CustomerAddress extends Model
{
    protected $table = 'commerce_customer_addresses';

    /** @var list<string> */
    protected $fillable = [
        'customer_id',
        'title',
        'province',
        'city',
        'postal_code',
        'address_line',
        'latitude',
        'longitude',
        'is_default',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'is_default' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
