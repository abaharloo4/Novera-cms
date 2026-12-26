<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Core\Actions\RbacManager;
use App\Core\Models\Member;
use App\Models\User;

it('grants permissions via roles and gives super-admin full access', function (): void {
    $rbac = new RbacManager(new AuditLogger);

    $superAdminRole = $rbac->ensureRole(RbacManager::SUPER_ADMIN_SLUG, 'Super Admin', isSystem: true);
    $editorRole = $rbac->ensureRole('content-manager', 'Content Manager');

    $rbac->registerPermission('content.page.publish', 'content', 'Publish Pages');
    $rbac->registerPermission('core.settings.update', 'core', 'Update Settings');
    $rbac->syncRolePermissions($editorRole, ['content.page.publish']);

    $editor = User::factory()->create();
    $rbac->assignRole($editor, $editorRole);

    $admin = User::factory()->create();
    $rbac->assignRole($admin, $superAdminRole);

    expect($editor->hasPermission('content.page.publish'))->toBeTrue();
    expect($editor->hasPermission('core.settings.update'))->toBeFalse();
    expect($admin->hasPermission('core.settings.update'))->toBeTrue();
});

it('prevents deleting system roles or roles with assigned users', function (): void {
    $rbac = new RbacManager(new AuditLogger);

    $superAdmin = $rbac->ensureRole(RbacManager::SUPER_ADMIN_SLUG, 'Super Admin', isSystem: true);
    $custom = $rbac->ensureRole('support', 'Support');
    $user = User::factory()->create();
    $rbac->assignRole($user, $custom);

    expect(fn () => $rbac->deleteRole($superAdmin))->toThrow(RuntimeException::class);
    expect(fn () => $rbac->deleteRole($custom))->toThrow(RuntimeException::class);
});

it('isolates frontend members from admin staff users', function (): void {
    $member = Member::query()->create([
        'name' => 'علی رضایی',
        'mobile' => '09123456789',
        'locale' => 'fa',
    ]);

    expect(User::query()->count())->toBe(0);
    expect(Member::query()->where('mobile', '09123456789')->first()?->id)->toBe($member->id);
    expect(config('auth.guards.member.provider'))->toBe('members');
});
