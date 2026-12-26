<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $latest_version
 * @property string $min_core_version
 */
final class CloudProduct extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'latest_version',
        'min_core_version',
    ];

    /**
     * @return HasMany<CloudRelease, $this>
     */
    public function releases(): HasMany
    {
        return $this->hasMany(CloudRelease::class)->orderByDesc('released_at');
    }
}
