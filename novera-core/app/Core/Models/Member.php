<?php

declare(strict_types=1);

namespace App\Core\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string|null $name
 * @property string|null $mobile
 * @property string|null $email
 * @property string $status
 * @property string $locale
 */
final class Member extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;
    use SoftDeletes;

    protected $table = 'members';

    protected $fillable = [
        'name',
        'mobile',
        'email',
        'password',
        'status',
        'locale',
        'mobile_verified_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'mobile_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
        ];
    }
}
