<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $license_key_hash
 * @property string $license_key_prefix
 * @property string $customer_email
 * @property array<int, string> $entitlements_json
 * @property int $seat_limit
 * @property string $status
 * @property Carbon|null $expires_at
 */
final class CloudLicense extends Model
{
    protected $fillable = [
        'license_key_hash',
        'license_key_prefix',
        'customer_email',
        'entitlements_json',
        'seat_limit',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'entitlements_json' => 'array',
            'seat_limit' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<CloudActivation, $this>
     */
    public function activations(): HasMany
    {
        return $this->hasMany(CloudActivation::class);
    }
}
