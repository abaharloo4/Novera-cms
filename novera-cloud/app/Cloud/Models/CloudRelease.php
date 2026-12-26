<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cloud_product_id
 * @property string $version
 * @property string $min_core_version
 * @property string $sha256
 * @property string $signature_b64
 * @property string $key_id
 * @property string $artifact_path
 * @property string|null $changelog
 * @property Carbon $released_at
 */
final class CloudRelease extends Model
{
    protected $fillable = [
        'cloud_product_id',
        'version',
        'min_core_version',
        'sha256',
        'signature_b64',
        'key_id',
        'artifact_path',
        'changelog',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CloudProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(CloudProduct::class, 'cloud_product_id');
    }
}
