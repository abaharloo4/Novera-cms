<?php

declare(strict_types=1);

use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;

it('manages builder templates via HTTP endpoints with RBAC and safe import validation', function (): void {
    $perm = Permission::query()->firstOrCreate(['name' => 'builder.edit'], ['module' => 'builder', 'label' => 'Edit Builder']);
    $role = Role::query()->firstOrCreate(['slug' => 'pb_tpl_editor'], ['name' => 'Template Editor']);
    $role->permissions()->syncWithoutDetaching([$perm->id]);

    $editor = User::factory()->create();
    $editor->roles()->syncWithoutDetaching([$role->id]);

    $guestUser = User::factory()->create();

    $this->actingAs($guestUser)
        ->getJson(route('novera.builder.templates.index'))
        ->assertForbidden();

    $createRes = $this->actingAs($editor)
        ->postJson(route('novera.builder.templates.store'), [
            'title' => 'بخش معرفی محصول',
            'type' => 'section',
            'locale' => 'fa',
            'payload' => [
                'schema_version' => 2,
                'sections' => [[
                    'id' => 'tpl_s1',
                    'type' => 'section',
                    'children' => [[
                        'id' => 'tpl_h1',
                        'type' => 'heading',
                        'settings' => ['text' => 'معرفی', 'level' => 2],
                    ]],
                ]],
            ],
        ])
        ->assertCreated();

    $templateId = (int) $createRes->json('id');
    expect($templateId)->toBeGreaterThan(0);

    $this->actingAs($editor)
        ->getJson(route('novera.builder.templates.index'))
        ->assertOk()
        ->assertJsonFragment(['title' => 'بخش معرفی محصول']);

    $exportRes = $this->actingAs($editor)
        ->get(route('novera.builder.templates.export', $templateId))
        ->assertOk();

    $this->actingAs($editor)
        ->postJson(route('novera.builder.templates.import'), ['json' => $exportRes->getContent()])
        ->assertCreated()
        ->assertJsonFragment(['title' => 'بخش معرفی محصول']);

    $this->actingAs($editor)
        ->postJson(route('novera.builder.templates.import'), ['json' => '{broken-json'])
        ->assertStatus(422);

    $this->actingAs($editor)
        ->deleteJson(route('novera.builder.templates.destroy', $templateId))
        ->assertOk();
});
