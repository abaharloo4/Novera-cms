<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key_id
 * @property string $algorithm
 * @property string $public_key_pem
 * @property string $private_key_encrypted
 * @property bool $is_active
 */
final class CloudSigningKey extends Model
{
    protected $fillable = [
        'key_id',
        'algorithm',
        'public_key_pem',
        'private_key_encrypted',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
