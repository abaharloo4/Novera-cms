<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Payment extends Model
{
    protected $table = 'commerce_payments';

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'gateway',
        'authority',
        'ref_id',
        'amount_rial',
        'status',
        'meta',
        'verified_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'order_id' => 'integer',
        'amount_rial' => 'integer',
        'meta' => 'array',
        'verified_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
