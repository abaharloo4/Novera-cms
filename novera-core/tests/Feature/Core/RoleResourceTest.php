<?php

declare(strict_types=1);

use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use App\Ops\Actions\CreateSuperAdmin;
use Database\Seeders\RolesSeeder;

it('protects super-admin, system roles, and in-use roles from deletion', function (): void {
    $this->seed(RolesSeeder::class);

    $admin = app(CreateSuperAdmin::class)->handle(
        email: 'owner-roles@novera.ir',
        password: 'StrongPassword#2026',
    );
    $this->actingAs($admin);

    $superAdminRole = Role::query()->where('slug', RbacManager::SUPER_ADMIN_SLUG)->firstOrFail();
    expect(RoleResource::canDelete($superAdminRole))->toBeFalse();

    $customUnused = Role::query()->create(['slug' => 'unused-role', 'name' => 'Unused Role', 'is_system' => false]);
    expect(RoleResource::canDelete($customUnused))->toBeTrue();

    $customUsed = Role::query()->create(['slug' => 'used-role', 'name' => 'Used Role', 'is_system' => false]);
    $member = User::factory()->create();
    $member->roles()->attach($customUsed->id);
    expect(RoleResource::canDelete($customUsed))->toBeFalse();
});
