<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $field_group_id
 * @property string $key
 * @property string $label
 * @property string $type
 * @property bool $is_required
 * @property bool $is_filterable
 * @property array<string, mixed>|null $options_json
 * @property int $sort_order
 */
final class FieldDefinition extends Model
{
    protected $fillable = [
        'field_group_id',
        'key',
        'label',
        'type',
        'is_required',
        'is_filterable',
        'options_json',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'options_json' => 'array',
            'sort_order' => 'integer',
        ];
    }
}
