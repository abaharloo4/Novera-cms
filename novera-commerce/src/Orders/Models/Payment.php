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
        'gateway_ref',
        'authority',
        'tracking_code',
        'status',
        'amount_rial',
        'receipt_path',
        'idempotency_key',
        'meta_json',
        'verified_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'order_id' => 'integer',
        'amount_rial' => 'integer',
        'meta_json' => 'array',
        'verified_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
