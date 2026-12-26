<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cloud_license_id
 * @property string $domain
 * @property bool $is_staging
 * @property string $status
 * @property Carbon $last_seen_at
 */
final class CloudActivation extends Model
{
    protected $fillable = [
        'cloud_license_id',
        'domain',
        'is_staging',
        'status',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_staging' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CloudLicense, $this>
     */
    public function license(): BelongsTo
    {
        return $this->belongsTo(CloudLicense::class, 'cloud_license_id');
    }
}
