<?php

declare(strict_types=1);

namespace Novera\Commerce\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WalletTransaction extends Model
{
    public $timestamps = false;

    protected $table = 'commerce_wallet_transactions';

    /** @var list<string> */
    protected $fillable = [
        'wallet_id',
        'type',
        'amount_rial',
        'balance_after_rial',
        'reference_key',
        'description',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'wallet_id' => 'integer',
        'amount_rial' => 'integer',
        'balance_after_rial' => 'integer',
        'created_at' => 'datetime',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }
}
