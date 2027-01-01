<?php

declare(strict_types=1);

use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Models\BuilderDocument;

it('imports Elementor JSON via HTTP and creates a draft document returning 201', function (): void {
    $perm = Permission::query()->firstOrCreate(
        ['name' => 'builder.edit'],
        ['module' => 'builder', 'label' => 'Edit Builder'],
    );
    $role = Role::query()->firstOrCreate(
        ['slug' => 'pb_elementor_importer'],
        ['name' => 'Elementor Importer'],
    );
    $role->permissions()->syncWithoutDetaching([$perm->id]);

    $user = User::factory()->create();
    $user->roles()->syncWithoutDetaching([$role->id]);

    $elementorJson = json_encode([
        'title' => 'صفحه تستی المنتور',
        'type' => 'page',
        'version' => '0.4',
        'content' => [[
            'id' => 'sec1',
            'elType' => 'section',
            'settings' => [],
            'elements' => [[
                'id' => 'col1',
                'elType' => 'column',
                'settings' => ['_column_size' => 100],
                'elements' => [[
                    'id' => 'h1',
                    'elType' => 'widget',
                    'widgetType' => 'heading',
                    'settings' => [
                        'title' => 'عنوان آزمایشی',
                        'header_size' => 'h1',
                    ],
                    'elements' => [],
                ]],
            ]],
        ]],
    ], JSON_THROW_ON_ERROR);

    $response = $this->actingAs($user)->postJson('/admin/builder/import/elementor', [
        'title' => 'سند واردشده از المنتور',
        'json' => $elementorJson,
        'source_dir' => 'rtl',
        'locale' => 'fa',
    ]);

    $response->assertCreated()
        ->assertJsonPath('status', 'draft')
        ->assertJsonStructure(['status', 'document_id', 'report']);

    $docId = (int) $response->json('document_id');
    $doc = BuilderDocument::query()->find($docId);

    expect($doc)->not->toBeNull();
    expect($doc?->status)->toBe('draft');
    expect($doc?->title)->toBe('سند واردشده از المنتور');
    expect($doc?->active_revision_id)->not->toBeNull();
});
