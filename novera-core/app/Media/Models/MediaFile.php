<?php

declare(strict_types=1);

namespace App\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $folder_id
 * @property string $disk
 * @property string $visibility
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property string $extension
 * @property int $size_bytes
 * @property string|null $alt_text
 * @property string|null $title
 * @property string $checksum_sha256
 */
final class MediaFile extends Model
{
    protected $fillable = [
        'folder_id',
        'disk',
        'visibility',
        'path',
        'original_name',
        'mime_type',
        'extension',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'title',
        'checksum_sha256',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return HasMany<MediaUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }
}
