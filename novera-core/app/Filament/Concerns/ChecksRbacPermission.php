<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Core\Actions\RbacManager;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksRbacPermission
{
    protected static function requiredPermissionPrefix(): string
    {
        return 'system.manage';
    }

    protected static function userHas(string $action): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole(RbacManager::SUPER_ADMIN_SLUG)) {
            return true;
        }

        return $user->hasPermission(static::requiredPermissionPrefix().'.'.$action);
    }

    public static function canViewAny(): bool
    {
        return static::userHas('view');
    }

    public static function canCreate(): bool
    {
        return static::userHas('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::userHas('edit');
    }

    public static function canDelete(Model $record): bool
    {
        return static::userHas('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::userHas('delete');
    }
}
