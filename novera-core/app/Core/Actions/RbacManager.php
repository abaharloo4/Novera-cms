<?php

declare(strict_types=1);

namespace App\Core\Actions;

use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;
use RuntimeException;

final class RbacManager
{
    public const string SUPER_ADMIN_SLUG = 'super-admin';

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function ensureRole(string $slug, string $name, bool $isSystem = false): Role
    {
        return Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'is_system' => $isSystem],
        );
    }

    public function registerPermission(string $name, string $module, ?string $label = null): Permission
    {
        return Permission::query()->firstOrCreate(
            ['name' => $name],
            ['module' => $module, 'label' => $label],
        );
    }

    /**
     * @param  list<string>  $permissionNames
     */
    public function syncRolePermissions(Role $role, array $permissionNames, ?string $actorId = null): void
    {
        $before = $role->permissions()->pluck('name')->all();
        $ids = Permission::query()->whereIn('name', $permissionNames)->pluck('id')->all();
        $role->permissions()->sync($ids);

        $this->audit->record(
            action: 'rbac.role_permissions_synced',
            entityType: 'role',
            entityId: (string) $role->id,
            before: ['permissions' => $before],
            after: ['permissions' => $permissionNames],
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );
    }

    public function assignRole(User $user, Role $role, ?string $actorId = null): void
    {
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->audit->record(
            action: 'rbac.role_assigned',
            entityType: 'user',
            entityId: (string) $user->id,
            after: ['role' => $role->slug],
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );
    }

    public function deleteRole(Role $role): void
    {
        if ($role->is_system || $role->slug === self::SUPER_ADMIN_SLUG) {
            throw new RuntimeException("System role [{$role->slug}] cannot be deleted.");
        }

        if ($role->users()->exists()) {
            throw new RuntimeException("Role [{$role->slug}] still has assigned users and cannot be deleted.");
        }

        $role->delete();
    }
}
