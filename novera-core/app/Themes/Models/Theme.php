<?php

declare(strict_types=1);

namespace App\Themes\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $version
 * @property string|null $parent_slug
 * @property bool $is_active
 * @property array<string, mixed>|null $manifest_json
 */
final class Theme extends Model
{
    protected $table = 'themes';

    protected $fillable = [
        'slug',
        'name',
        'version',
        'parent_slug',
        'is_active',
        'manifest_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'manifest_json' => 'array',
        ];
    }
}
