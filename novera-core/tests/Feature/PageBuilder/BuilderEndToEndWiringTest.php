<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

function makeBuilderUser(string $slug, array $permNames): User
{
    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
    $ids = [];
    foreach ($permNames as $permName) {
        $perm = Permission::query()->firstOrCreate(
            ['name' => $permName],
            ['module' => 'builder', 'label' => $permName],
        );
        $ids[] = $perm->id;
    }
    $role->permissions()->syncWithoutDetaching($ids);
    $user = User::factory()->create();
    $user->roles()->syncWithoutDetaching([$role->id]);

    return $user;
}

it('returns quality warnings during publish via HTTP without blocking valid content', function (): void {
    $user = makeBuilderUser('pb_pub_user', ['builder.edit', 'builder.publish']);
    $service = new DocumentService(new CompilerService(new BlockRegistry, new DocumentSchemaValidator), new AuditLogger);
    $doc = $service->create('تست کیفیت', 'page', 'fa', 'quality-test', [
        'schema_version' => 2,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'تیتر', 'level' => 1]],
                ['id' => 'h3', 'type' => 'heading', 'settings' => ['text' => 'پرش', 'level' => 3]],
                ['id' => 'img1', 'type' => 'image', 'settings' => ['src' => 'https://novera.ir/a.jpg', 'alt' => '']],
            ],
        ]],
    ]);

    $res = $this->actingAs($user)
        ->postJson(route('novera.builder.publish', $doc))
        ->assertOk();

    $codes = array_column($res->json('quality_warnings') ?? [], 'code');
    expect($codes)->toContain('heading_skip');
    expect($codes)->toContain('missing_alt');
});

it('enforces concurrent edit locks via HTTP heartbeat, conflict, takeover, and release endpoints', function (): void {
    $userA = makeBuilderUser('pb_lock_a', ['builder.edit']);
    $userB = makeBuilderUser('pb_lock_b', ['builder.edit']);
    $service = new DocumentService(new CompilerService(new BlockRegistry, new DocumentSchemaValidator), new AuditLogger);
    $doc = $service->create('تست قفل', 'page', 'fa', 'lock-test');

    $this->actingAs($userA)
        ->postJson(route('novera.builder.lock.heartbeat', $doc))
        ->assertOk()
        ->assertJsonPath('acquired', true);

    $this->actingAs($userB)
        ->postJson(route('novera.builder.lock.heartbeat', $doc))
        ->assertStatus(423)
        ->assertJsonPath('acquired', false);

    $this->actingAs($userB)
        ->postJson(route('novera.builder.lock.takeover', $doc))
        ->assertOk()
        ->assertJsonPath('acquired', true);

    $this->actingAs($userB)
        ->deleteJson(route('novera.builder.lock.release', $doc))
        ->assertOk();

    $this->actingAs($userA)
        ->postJson(route('novera.builder.lock.heartbeat', $doc))
        ->assertOk()
        ->assertJsonPath('acquired', true);
});

it('generates expiring private preview URLs accessible without login when signed token is valid', function (): void {
    $editor = makeBuilderUser('pb_prev_editor', ['builder.edit']);
    $service = new DocumentService(new CompilerService(new BlockRegistry, new DocumentSchemaValidator), new AuditLogger);
    $doc = $service->create('پیش‌نمایش خصوصی', 'page', 'fa', 'priv-prev', [
        'schema_version' => 2,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'محتوای محرمانه پیش‌نمایش', 'level' => 1]],
            ],
        ]],
    ]);

    $tokenRes = $this->actingAs($editor)
        ->postJson(route('novera.builder.preview-token', $doc))
        ->assertOk();

    $token = (string) $tokenRes->json('token');
    expect($token)->not->toBe('');

    auth()->logout();

    $this->get(route('novera.builder.shared-preview', ['document' => $doc->id, 'token' => $token]))
        ->assertOk()
        ->assertSee('محتوای محرمانه پیش‌نمایش');

    $this->get(route('novera.builder.shared-preview', ['document' => $doc->id, 'token' => 'bad.token']))
        ->assertForbidden();
});
