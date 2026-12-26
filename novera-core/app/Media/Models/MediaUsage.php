<?php

declare(strict_types=1);

namespace App\Media\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $media_file_id
 * @property string $usable_type
 * @property string $usable_id
 * @property string $field
 */
final class MediaUsage extends Model
{
    protected $fillable = ['media_file_id', 'usable_type', 'usable_id', 'field'];
}
