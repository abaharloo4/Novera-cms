<?php

declare(strict_types=1);

namespace App\Api\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $url
 * @property array<int, string> $events_json
 * @property string $secret_encrypted
 * @property bool $is_active
 * @property int $consecutive_failures
 */
final class WebhookEndpoint extends Model
{
    protected $fillable = [
        'url',
        'events_json',
        'secret_encrypted',
        'is_active',
        'consecutive_failures',
    ];

    protected function casts(): array
    {
        return [
            'events_json' => 'array',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
        ];
    }
}
