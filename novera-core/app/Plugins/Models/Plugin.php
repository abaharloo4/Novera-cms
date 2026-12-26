<?php

declare(strict_types=1);

namespace App\Plugins\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $version
 * @property string $status
 * @property bool $is_signed
 * @property bool $requires_ioncube
 * @property array<string, mixed> $manifest_json
 * @property int $error_count
 * @property string|null $last_error
 */
final class Plugin extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'version',
        'status',
        'is_signed',
        'requires_ioncube',
        'manifest_json',
        'error_count',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_signed' => 'boolean',
            'requires_ioncube' => 'boolean',
            'manifest_json' => 'array',
            'error_count' => 'integer',
        ];
    }
}
