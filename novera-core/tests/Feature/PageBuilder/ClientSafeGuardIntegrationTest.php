<?php

declare(strict_types=1);

use App\Core\Contracts\HookBusInterface;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockRegistry;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Registries\ExtensionRegistry;
use Novera\BuilderPro\Bootstrap\BuilderProServiceProvider;
use Novera\BuilderPro\ProPluginHooks;

function bootProForClientSafeTest(): void
{
    $proRoot = dirname(base_path()).DIRECTORY_SEPARATOR.'novera-builder-pro';
    spl_autoload_register(static function (string $class) use ($proRoot): void {
        if (str_starts_with($class, 'Novera\\BuilderPro\\Bootstrap\\')) {
            $file = $proRoot.'/bootstrap/'.substr($class, strlen('Novera\\BuilderPro\\Bootstrap\\')).'.php';
            if (is_file($file)) {
                require_once $file;
            }

            return;
        }
        if (str_starts_with($class, 'Novera\\BuilderPro\\')) {
            $rel = str_replace('\\', '/', substr($class, strlen('Novera\\BuilderPro\\')));
            $file = $proRoot.'/src/'.$rel.'.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    });

    $extensions = new ExtensionRegistry;
    $extensions->registerPlugin(PluginManifest::fromArray([
        'id' => 'novera/builder-pro',
        'name' => 'Novera Builder Pro',
        'version' => '1.0.0',
        'capabilities' => ['builder.blocks.register', 'builder.editor.extend', 'builder.templates.register'],
    ]));

    $provider = new BuilderProServiceProvider(app());
    $provider->register();
    $provider->boot(new BlockRegistry, $extensions, app(HookBusInterface::class), app(ProPluginHooks::class));
}

it('rejects structural deletion on a client-safe document even if incoming payload omits client_safe flag', function (): void {
    bootProForClientSafeTest();

    $author = User::factory()->create();
    $documents = app(DocumentService::class);

    $initialPayload = [
        'schema_version' => 3,
        'type' => 'page',
        'meta' => ['client_safe' => true],
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'تیتر اصلی']],
                ['id' => 'b1', 'type' => 'button', 'settings' => ['label' => 'شروع', 'url' => '#']],
            ],
        ]],
    ];

    $doc = $documents->create(
        title: 'صفحه محافظت‌شده',
        docType: 'page',
        locale: 'fa',
        slug: 'client-safe-guard-test',
        initialPayload: $initialPayload,
        authorId: (int) $author->id,
    );

    // Editing allowed text with intact structure MUST succeed
    $allowedEdit = $initialPayload;
    $allowedEdit['sections'][0]['children'][0]['settings']['text'] = 'تیتر جدید';
    $saved = $documents->saveDraft($doc, $allowedEdit, authorId: (int) $author->id);
    expect($saved->json_payload['sections'][0]['children'][0]['settings']['text'])->toBe('تیتر جدید');

    // Deleting a node while stripping meta.client_safe MUST be rejected
    $tampered = [
        'schema_version' => 3,
        'type' => 'page',
        'meta' => [],
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'تیتر جدید']],
            ],
        ]],
    ];

    expect(fn () => $documents->saveDraft($doc->fresh() ?? $doc, $tampered, authorId: (int) $author->id))
        ->toThrow(RuntimeException::class);
});
