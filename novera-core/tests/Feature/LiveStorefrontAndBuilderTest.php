<?php

declare(strict_types=1);

use App\Ops\Actions\CreateSuperAdmin;
use App\PageBuilder\Actions\DocumentService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;

it('renders the seeded published Persian home page with RTL and security headers', function (): void {
    $this->seed([DatabaseSeeder::class, DemoSeeder::class]);

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('معماری هوشمند برای ساخت وب‌سایت و فروشگاه با نوورا CMS');
    $response->assertSee('dir="rtl"', false);
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('allows authenticated staff to open the Page Builder, save drafts, and publish live updates', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = app(CreateSuperAdmin::class)->handle(
        email: 'admin@novera.ir',
        password: 'StrongPassword#2026',
    );
    $doc = app(DocumentService::class)->create('درباره ما', 'page', 'fa', 'about');

    $this->actingAs($admin)
        ->get(route('novera.builder.edit', $doc))
        ->assertOk()
        ->assertSee('novera-builder-root');

    $payload = [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [[
                'id' => 'h1',
                'type' => 'heading',
                'settings' => ['text' => 'صفحه درباره ما — منتشرشده', 'level' => 1],
            ]],
        ]],
    ];

    $this->actingAs($admin)
        ->postJson(route('novera.builder.draft', $doc), ['document' => $payload])
        ->assertOk()
        ->assertJson(['status' => 'saved']);

    $this->actingAs($admin)
        ->postJson(route('novera.builder.publish', $doc), ['document' => $payload])
        ->assertOk()
        ->assertJson(['status' => 'published']);

    $this->get('/about')
        ->assertOk()
        ->assertSee('صفحه درباره ما — منتشرشده');
});
