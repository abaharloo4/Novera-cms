<?php

declare(strict_types=1);

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $scope
 * @property string $scope_id
 * @property string $key
 * @property string $type
 * @property string|null $value
 * @property bool $is_encrypted
 */
final class Setting extends Model
{
    protected $fillable = [
        'scope',
        'scope_id',
        'key',
        'type',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }
}
