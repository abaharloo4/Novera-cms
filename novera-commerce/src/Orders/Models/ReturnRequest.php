<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ReturnRequest extends Model
{
    protected $table = 'commerce_return_requests';

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'status',
        'reason',
        'notes',
        'refund_amount_rial',
        'resolved_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'order_id' => 'integer',
        'refund_amount_rial' => 'integer',
        'resolved_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
