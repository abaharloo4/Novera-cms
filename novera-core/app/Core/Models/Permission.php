<?php

declare(strict_types=1);

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $module
 * @property string|null $label
 */
final class Permission extends Model
{
    protected $fillable = ['name', 'module', 'label'];
}
