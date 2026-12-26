<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $singular_label
 * @property string $plural_label
 * @property string|null $icon
 * @property bool $is_system
 * @property bool $is_public
 * @property bool $has_archive
 * @property array<int, string>|null $supports_json
 */
final class PostType extends Model
{
    protected $fillable = [
        'slug',
        'singular_label',
        'plural_label',
        'icon',
        'is_system',
        'is_public',
        'has_archive',
        'supports_json',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_public' => 'boolean',
            'has_archive' => 'boolean',
            'supports_json' => 'array',
        ];
    }
}
