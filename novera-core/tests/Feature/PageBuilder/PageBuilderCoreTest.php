<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockDefinition;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('compiles responsive Grid/Flex pages with Design Tokens and keeps published output isolated from drafts', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);
    $service = new DocumentService($compiler, new AuditLogger);

    $doc = $service->create('صفحه اصلی', 'page', 'fa', 'home', [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'style' => ['background' => ['$token' => 'color.surface'], 'padding_block' => ['desktop' => 48, 'mobile' => 20]],
            'children' => [[
                'id' => 'c1',
                'type' => 'container',
                'settings' => ['layout' => 'grid', 'columns' => ['desktop' => 2, 'mobile' => 1], 'gap' => 24],
                'children' => [
                    ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'خوش آمدید به نوورا', 'level' => 1]],
                    ['id' => 'b1', 'type' => 'button', 'settings' => ['label' => 'شروع کنید', 'url' => 'https://novera.ir', 'target' => '_blank']],
                ],
            ]],
        ]],
    ]);

    $compiled = $service->publish($doc, '1');

    expect($compiled->compiled_html)->toContain('<h1 class="nb-heading nb-n-h1">خوش آمدید به نوورا</h1>');
    expect($compiled->compiled_html)->toContain('rel="noopener noreferrer"');
    expect($compiled->compiled_css)->toContain('var(--nv-color-surface)');
    expect($compiled->compiled_css)->toContain('grid-template-columns: repeat(2, minmax(0, 1fr))');
    expect($compiled->compiled_css)->toContain('@media (max-width: 767px)');

    $service->saveDraft($doc, [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'پیش‌نویس منتشرنشده']]],
        ]],
    ], isAutosave: true);

    expect($service->getPublished($doc)?->compiled_html)->toContain('خوش آمدید به نوورا');
    expect($service->getPublished($doc)?->compiled_html)->not->toContain('پیش‌نویس منتشرنشده');
});

it('sanitizes XSS payloads, migrates old block schemas, and renders safe placeholders for missing plugin blocks', function (): void {
    $registry = new BlockRegistry;
    $registry->register(new BlockDefinition(
        type: 'custom.banner',
        label: 'Banner',
        category: 'pro',
        icon: 'star',
        schemaVersion: 2,
        isDynamic: false,
        settingsSchema: ['headline' => ['type' => 'text']],
        renderer: static fn (array $s, string $c, string $cls): string => "<div class=\"{$cls}\">".e((string) ($s['headline'] ?? '')).'</div>',
        migrator: static fn (array $s, int $from): array => ['headline' => $s['old_title'] ?? 'migrated'],
    ));

    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 1,
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'r1', 'type' => 'rich_text', 'settings' => ['html' => '<p>سلام</p><img src=x onerror=alert(1)><script>evil()</script>']],
                ['id' => 'btn', 'type' => 'button', 'settings' => ['label' => 'Click', 'url' => 'javascript:alert(1)']],
                ['id' => 'old', 'type' => 'custom.banner', 'schema_version' => 1, 'settings' => ['old_title' => 'عنوان قدیم']],
                ['id' => 'missing', 'type' => 'deactivated_plugin.widget', 'settings' => []],
            ],
        ]],
    ]);

    expect($result['html'])->not->toContain('<script>');
    expect($result['html'])->not->toContain('onerror');
    expect($result['html'])->not->toContain('javascript:');
    expect($result['html'])->toContain('عنوان قدیم');
    expect($result['html'])->toContain('data-missing-block="deactivated_plugin.widget"');
});

it('rejects excessive nesting depth and compiles 500 nodes well under 2 seconds', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $deep = ['id' => 'leaf', 'type' => 'divider'];
    for ($i = 0; $i < 13; $i++) {
        $deep = ['id' => "d{$i}", 'type' => 'container', 'children' => [$deep]];
    }

    expect(fn () => $compiler->compile(['schema_version' => 1, 'sections' => [$deep]]))
        ->toThrow(InvalidArgumentException::class);

    $children = [];
    for ($i = 1; $i <= 500; $i++) {
        $children[] = ['id' => "h{$i}", 'type' => 'heading', 'settings' => ['text' => "تیتر شماره {$i}", 'level' => 3]];
    }

    $start = microtime(true);
    $compiled = $compiler->compile([
        'schema_version' => 1,
        'sections' => [['id' => 's1', 'type' => 'section', 'children' => $children]],
    ]);
    $elapsedMs = (microtime(true) - $start) * 1000;

    expect($elapsedMs)->toBeLessThan(2000.0);
    expect($compiled['html'])->toContain('تیتر شماره 500');
});

it('publishes the newly supplied document on first and second publish requests', function (): void {
    $role = Role::query()->firstOrCreate(
        ['slug' => 'builder-tester'],
        ['name' => 'Builder Tester'],
    );
    $permissions = ['builder.edit', 'builder.publish'];
    foreach ($permissions as $perm) {
        $p = Permission::query()->firstOrCreate(
            ['name' => $perm],
            ['module' => 'builder', 'label' => $perm],
        );
        $role->permissions()->syncWithoutDetaching([$p->id]);
    }

    $user = User::factory()->create();
    $user->roles()->syncWithoutDetaching([$role->id]);

    $service = app(DocumentService::class);
    $doc = $service->create('تست انتشار', 'page', 'fa', 'publish-test', [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'نسخه اولیه', 'level' => 1]]],
        ]],
    ], $user->id);

    $firstPayload = [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'انتشار اول جدید', 'level' => 1]]],
        ]],
    ];

    $this->actingAs($user)
        ->postJson(route('novera.builder.publish', $doc), ['document' => $firstPayload])
        ->assertOk()
        ->assertJsonPath('status', 'published');

    expect($service->getPublished($doc)?->compiled_html)->toContain('انتشار اول جدید');

    $secondPayload = [
        'schema_version' => 1,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'انتشار دوم جدید', 'level' => 1]]],
        ]],
    ];

    $this->actingAs($user)
        ->postJson(route('novera.builder.publish', $doc), ['document' => $secondPayload])
        ->assertOk()
        ->assertJsonPath('status', 'published');

    expect($service->getPublished($doc)?->compiled_html)->toContain('انتشار دوم جدید');
    expect($service->getPublished($doc)?->compiled_html)->not->toContain('انتشار اول جدید');
});
