<?php

declare(strict_types=1);

namespace App\SeoSearch\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $source_path
 * @property string $target_path
 * @property int $status_code
 * @property int $hits
 * @property bool $is_active
 */
final class Redirect extends Model
{
    protected $fillable = [
        'source_path',
        'target_path',
        'status_code',
        'hits',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
