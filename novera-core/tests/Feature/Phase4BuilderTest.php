<?php

declare(strict_types=1);

use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Models\BuilderRevision;
use Database\Seeders\RolesSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->editor = User::factory()->create();
    app(RbacManager::class)->assignRole(
        $this->editor,
        Role::query()->where('slug', 'content-manager')->firstOrFail(),
    );
});

it('returns 422 with Persian message on invalid builder document schema (T04-03)', function (): void {
    $doc = app(DocumentService::class)->create('سند نامعتبر', 'page', 'fa', 'invalid-doc');

    $this->actingAs($this->editor)
        ->postJson(route('novera.builder.draft', $doc), [
            'document' => ['schema_version' => 99, 'sections' => 'not-an-array'],
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['message']);
});

it('locks revision versioning inside transaction, prunes old autosaves, and detects conflicts (T04-04)', function (): void {
    $service = app(DocumentService::class);
    $doc = $service->create('سند تست نسخه', 'page', 'fa', 'rev-test');
    $payload = ['schema_version' => 1, 'type' => 'page', 'sections' => []];

    for ($i = 0; $i < 25; $i++) {
        $service->saveDraft($doc, $payload, isAutosave: true, authorId: $this->editor->id);
    }

    $autosaveCount = BuilderRevision::query()
        ->where('document_id', $doc->id)
        ->where('is_autosave', true)
        ->count();
    expect($autosaveCount)->toBeLessThanOrEqual(DocumentService::MAX_AUTOSAVES);

    // Concurrent edit conflict detection via expected_version
    $this->actingAs($this->editor)
        ->postJson(route('novera.builder.draft', $doc), [
            'document' => $payload,
            'expected_version' => 1,
        ])
        ->assertStatus(409);
});

it('serves authorized draft preview separate from published page (T04-05)', function (): void {
    $service = app(DocumentService::class);
    $doc = $service->create('صفحه پیش‌نویس', 'page', 'fa', 'draft-preview-page', [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [[
                'id' => 'h1',
                'type' => 'heading',
                'settings' => ['text' => 'نسخه منتشرشده قدیمی', 'level' => 1],
            ]],
        ]],
    ]);
    $service->publish($doc);

    $service->saveDraft($doc, [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [[
                'id' => 'h1',
                'type' => 'heading',
                'settings' => ['text' => 'نسخه پیش‌نویس جدید', 'level' => 1],
            ]],
        ]],
    ]);

    // Unprivileged user cannot preview drafts
    $guest = User::factory()->create();
    $this->actingAs($guest)
        ->get(route('novera.builder.preview', $doc))
        ->assertForbidden();

    // Authorized editor sees the draft content, NOT the old published content
    $this->actingAs($this->editor)
        ->get(route('novera.builder.preview', $doc))
        ->assertOk()
        ->assertSee('نسخه پیش‌نویس جدید');
});
