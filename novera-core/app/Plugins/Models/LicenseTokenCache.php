<?php

declare(strict_types=1);

namespace App\Plugins\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $product_id
 * @property string $domain
 * @property string $raw_payload_json
 * @property string $signature_b64
 * @property string $key_id
 * @property Carbon $fetched_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $grace_until
 */
final class LicenseTokenCache extends Model
{
    protected $table = 'license_tokens_cache';

    protected $fillable = [
        'product_id',
        'domain',
        'raw_payload_json',
        'signature_b64',
        'key_id',
        'fetched_at',
        'expires_at',
        'grace_until',
    ];

    protected function casts(): array
    {
        return [
            'fetched_at' => 'datetime',
            'expires_at' => 'datetime',
            'grace_until' => 'datetime',
        ];
    }
}
