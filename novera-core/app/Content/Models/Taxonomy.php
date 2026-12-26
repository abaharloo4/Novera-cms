<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $label
 * @property bool $is_hierarchical
 * @property bool $is_system
 * @property array<int, string>|null $post_types_json
 */
final class Taxonomy extends Model
{
    protected $fillable = [
        'slug',
        'label',
        'is_hierarchical',
        'is_system',
        'post_types_json',
    ];

    protected function casts(): array
    {
        return [
            'is_hierarchical' => 'boolean',
            'is_system' => 'boolean',
            'post_types_json' => 'array',
        ];
    }
}
