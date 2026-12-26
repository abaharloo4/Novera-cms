<?php

declare(strict_types=1);

use App\Api\Domain\SsrfGuard;
use App\Content\Actions\ContentTypeManager;
use App\Content\Actions\EntryManager;
use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use App\Filament\Resources\Plugins\PluginResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\UserResource;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds RBAC roles and scopes content-manager strictly to content, media, and builder (T02-01)', function (): void {
    $this->seed(RolesSeeder::class);

    $cm = Role::query()->where('slug', 'content-manager')->firstOrFail();
    $perms = $cm->permissions()->pluck('name')->all();

    expect($perms)->toContain('entries.read', 'entries.write', 'entries.publish', 'media.read', 'media.write', 'builder.edit', 'builder.publish');
    expect($perms)->not->toContain('users.manage', 'plugins.manage', 'settings.write', 'webhooks.manage');
});

it('enforces Filament RBAC matrix and protects super-admin accounts (T02-02)', function (): void {
    $this->seed(RolesSeeder::class);
    $rbac = app(RbacManager::class);

    $superAdmin = User::factory()->create();
    $rbac->assignRole($superAdmin, Role::query()->where('slug', RbacManager::SUPER_ADMIN_SLUG)->firstOrFail());

    $cm = User::factory()->create();
    $rbac->assignRole($cm, Role::query()->where('slug', 'content-manager')->firstOrFail());

    $this->actingAs($cm);
    expect(UserResource::canViewAny())->toBeFalse();
    expect(PluginResource::canViewAny())->toBeFalse();
    expect(SettingResource::canViewAny())->toBeFalse();

    // Even a delegated user-manager cannot edit/delete a super-admin
    $userManagerRole = $rbac->ensureRole('user-manager', 'مدیر کاربران');
    $rbac->syncRolePermissions($userManagerRole, ['users.view', 'users.edit', 'users.delete']);
    $userManager = User::factory()->create();
    $rbac->assignRole($userManager, $userManagerRole);

    $this->actingAs($userManager);
    expect(UserResource::canEdit($superAdmin))->toBeFalse();
    expect(UserResource::canDelete($superAdmin))->toBeFalse();

    // Last super-admin cannot delete themselves
    $this->actingAs($superAdmin);
    expect(UserResource::canDelete($superAdmin))->toBeFalse();
});

it('blocks builder routes for users without builder permissions (T02-03)', function (): void {
    $doc = app(DocumentService::class)->create('صفحه تست', 'page', 'fa', 'sec-test');
    $unprivileged = User::factory()->create();

    $this->actingAs($unprivileged)->get(route('novera.builder.edit', $doc))->assertForbidden();
    $this->actingAs($unprivileged)->postJson(route('novera.builder.draft', $doc), ['document' => []])->assertForbidden();
    $this->actingAs($unprivileged)->postJson(route('novera.builder.publish', $doc))->assertForbidden();
});

it('does not seed a default admin user with a hardcoded password in DatabaseSeeder (T02-05)', function (): void {
    $this->seed(DatabaseSeeder::class);

    $superAdminRole = Role::query()->where('slug', RbacManager::SUPER_ADMIN_SLUG)->firstOrFail();
    expect($superAdminRole->users()->count())->toBe(0);
});

it('issues scoped RBAC token abilities and enforces API authorization (T02-06)', function (): void {
    $this->seed(RolesSeeder::class);
    app(ContentTypeManager::class)->seedBuiltInTypes();
    $rbac = app(RbacManager::class);

    $cm = User::factory()->create([
        'email' => 'cm@example.ir',
        'password' => Hash::make('StrongPass123'),
    ]);
    $rbac->assignRole($cm, Role::query()->where('slug', 'content-manager')->firstOrFail());

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'cm@example.ir',
        'password' => 'StrongPass123',
    ])->assertOk();

    $token = (string) $login->json('access_token');
    expect($cm->tokens()->firstOrFail()->abilities)->not->toContain('*');

    $this->withToken($token)->getJson('/api/v1/entries')->assertOk();
    $this->withToken($token)->getJson('/api/v1/webhooks')->assertForbidden();
});

it('sanitizes content_html on save in EntryManager (T02-07)', function (): void {
    $type = app(ContentTypeManager::class)->registerPostType('article', 'مقاله', 'مقالات');
    $entry = app(EntryManager::class)->create(
        postType: $type,
        locale: 'fa',
        title: 'تست امنیت',
        slug: 'xss-save-test',
        contentHtml: '<p>متن امن</p><script>alert(1)</script><img src="javascript:alert(2)" alt="x">',
        status: 'published',
    );

    $html = (string) $entry->translations()->firstOrFail()->content_html;
    expect($html)->toContain('متن امن');
    expect($html)->not->toContain('<script');
    expect($html)->not->toContain('javascript:');
});

it('blocks loopback, private, and metadata URLs in SsrfGuard (T02-08)', function (): void {
    expect(fn () => SsrfGuard::assertSafeUrl('https://127.0.0.1/hook'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://169.254.169.254/latest/meta-data'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://10.0.0.5/internal'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://localhost/admin'))->toThrow(InvalidArgumentException::class);
});
