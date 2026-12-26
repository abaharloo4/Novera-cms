<?php

declare(strict_types=1);

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $event_type
 * @property string|null $aggregate_type
 * @property string|null $aggregate_id
 * @property string $payload_json
 * @property string $status
 * @property int $attempts
 * @property Carbon $available_at
 * @property Carbon|null $processed_at
 * @property string|null $last_error
 */
final class OutboxMessage extends Model
{
    protected $table = 'outbox_messages';

    protected $fillable = [
        'event_type',
        'aggregate_type',
        'aggregate_id',
        'payload_json',
        'status',
        'attempts',
        'available_at',
        'processed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'available_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
