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

function bootUnlicensedBuilderPro(BlockRegistry $blocks, ExtensionRegistry $extensions, HookBusInterface $hooks): void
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

    $extensions->registerPlugin(PluginManifest::fromArray([
        'id' => 'novera/builder-pro',
        'name' => 'Novera Builder Pro',
        'version' => '1.0.0',
        'capabilities' => ['builder.blocks.register', 'builder.editor.extend', 'builder.templates.register'],
    ]));

    $provider = new BuilderProServiceProvider(app());
    $provider->register();
    $provider->boot($blocks, $extensions, $hooks, app(ProPluginHooks::class));
}

it('registers pro widgets as locked even without a license', function (): void {
    $blocks = new BlockRegistry;
    $extensions = new ExtensionRegistry;
    $hooks = app(HookBusInterface::class);

    bootUnlicensedBuilderPro($blocks, $extensions, $hooks);

    $widget = $blocks->getWidget('pro.pricing_table');
    expect($widget)->not->toBeNull();
    expect($widget?->toEditorMetadata()['locked'] ?? null)->toBeTrue();
});

it('rejects adding or modifying pro nodes without a license while preserving untouched pro nodes', function (): void {
    $blocks = new BlockRegistry;
    $extensions = new ExtensionRegistry;
    $hooks = app(HookBusInterface::class);

    bootUnlicensedBuilderPro($blocks, $extensions, $hooks);

    $author = User::factory()->create();
    $documents = app(DocumentService::class);

    $initialProPayload = [
        'schema_version' => 3,
        'type' => 'page',
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'سلام']],
                ['id' => 'p1', 'type' => 'pro.pricing_table', 'settings' => ['title' => 'پلن قبلی']],
            ],
        ]],
    ];

    $doc = $documents->create(
        title: 'صفحه پرو',
        docType: 'page',
        locale: 'fa',
        slug: 'pro-expiry-test',
        initialPayload: $initialProPayload,
        authorId: (int) $author->id,
    );

    // Untouched pro node + free text change MUST be preserved
    $untouchedPayload = $initialProPayload;
    $untouchedPayload['sections'][0]['children'][0]['settings']['text'] = 'سلام ویرایش‌شده';
    $saved = $documents->saveDraft($doc, $untouchedPayload, authorId: (int) $author->id);
    expect($saved->json_payload)->toBe($untouchedPayload);

    // Modifying existing pro node MUST be rejected
    $modifiedProPayload = $initialProPayload;
    $modifiedProPayload['sections'][0]['children'][1]['settings']['title'] = 'پلن هک‌شده';
    expect(fn () => $documents->saveDraft($doc->fresh() ?? $doc, $modifiedProPayload, authorId: (int) $author->id))
        ->toThrow(RuntimeException::class);

    // Adding a brand new pro node MUST be rejected
    $addedProPayload = $initialProPayload;
    $addedProPayload['sections'][0]['children'][] = [
        'id' => 'p2',
        'type' => 'pro.countdown',
        'settings' => ['label' => 'جدید'],
    ];
    expect(fn () => $documents->saveDraft($doc->fresh() ?? $doc, $addedProPayload, authorId: (int) $author->id))
        ->toThrow(RuntimeException::class);
});
