<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Novera\Commerce\Customers\Models\Customer;

final class Wallet extends Model
{
    protected $table = 'commerce_wallets';

    /** @var list<string> */
    protected $fillable = [
        'customer_id',
        'balance_rial',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'balance_rial' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'wallet_id');
    }
}
