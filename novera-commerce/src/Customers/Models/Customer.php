<?php

declare(strict_types=1);

namespace Novera\Commerce\Customers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Novera\Commerce\Payments\Models\Wallet;

final class Customer extends Model
{
    protected $table = 'commerce_customers';

    /** @var list<string> */
    protected $fillable = [
        'phone',
        'full_name',
        'email',
        'national_code',
        'status',
        'meta_json',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'meta_json' => 'array',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, 'customer_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'customer_id');
    }
}
