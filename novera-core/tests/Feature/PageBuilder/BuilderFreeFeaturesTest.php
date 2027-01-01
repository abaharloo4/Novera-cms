<?php

declare(strict_types=1);

use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\PageBuilder\Models\BuilderRevision;

it('compiles core blocks without inline style attributes and enforces embed allowlist', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $compiled = $compiler->compile([
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'sp1', 'type' => 'spacer', 'settings' => ['height' => 48]],
                ['id' => 'ic1', 'type' => 'icon', 'settings' => ['symbol' => '✓', 'size' => 36]],
                ['id' => 'il1', 'type' => 'icon_list', 'settings' => ['items' => "اول\nدوم"]],
                ['id' => 'v1', 'type' => 'video', 'settings' => ['url' => 'https://example.com/v.mp4']],
                ['id' => 'e_ok', 'type' => 'embed', 'settings' => ['url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ']],
                ['id' => 'e_bad', 'type' => 'embed', 'settings' => ['url' => 'https://evil.example/frame']],
                ['id' => 'ap1', 'type' => 'aparat', 'settings' => ['video_hash' => 'abc123']],
            ],
        ]],
    ]);

    expect($compiled['html'])->not->toContain('style=');
    expect($compiled['css'])->toContain('block-size: 48px;');
    expect($compiled['css'])->toContain('font-size: 36px;');
    expect($compiled['css'])->toContain('.nb-video-el');
    expect($compiled['css'])->toContain('.nb-icon-list');
    expect($compiled['html'])->toContain('https://www.youtube.com/embed/dQw4w9WgXcQ');
    expect($compiled['html'])->toContain('sandbox=');
    expect($compiled['html'])->toContain('data-embed-blocked="true"');
    expect($compiled['html'])->not->toContain('evil.example');
    expect($compiled['html'])->toContain('https://www.aparat.com/video/video/embed/videohash/abc123/vt/frame');
});

it('serves server-rendered preview matching published output, revisions, restore, and unpublish', function (): void {
    $role = Role::query()->firstOrCreate(['slug' => 'builder-free-test'], ['name' => 'Builder Free Test']);
    foreach (['builder.edit', 'builder.publish'] as $slug) {
        $perm = Permission::query()->firstOrCreate(['name' => $slug], ['module' => 'builder', 'label' => $slug]);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
    }
    $user = User::factory()->create();
    $user->roles()->attach($role->id);

    $service = app(DocumentService::class);
    $doc = $service->create('تست رندر', 'page', 'fa', 'render-test', [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'نسخه یک', 'level' => 1]]],
        ]],
    ], $user->id);
    $firstRevId = (int) $doc->active_revision_id;

    $v2Payload = [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'نسخه دو', 'level' => 1]]],
        ]],
    ];

    $renderRes = $this->actingAs($user)
        ->postJson(route('novera.builder.render', $doc), ['document' => $v2Payload])
        ->assertOk();

    $this->actingAs($user)
        ->postJson(route('novera.builder.publish', $doc), ['document' => $v2Payload])
        ->assertOk();

    $published = $service->getPublished($doc);
    expect($published?->content_hash)->toBe($renderRes->json('content_hash'));

    $this->actingAs($user)
        ->getJson(route('novera.builder.revisions.index', $doc))
        ->assertOk()
        ->assertJsonCount(2, 'items');

    $firstRev = BuilderRevision::query()->findOrFail($firstRevId);
    $this->actingAs($user)
        ->postJson(route('novera.builder.revisions.restore', [$doc, $firstRev]))
        ->assertOk()
        ->assertJsonPath('status', 'restored');

    $this->actingAs($user)
        ->postJson(route('novera.builder.unpublish', $doc))
        ->assertOk()
        ->assertJsonPath('status', 'draft');

    expect($doc->fresh()?->status)->toBe('draft');
});
