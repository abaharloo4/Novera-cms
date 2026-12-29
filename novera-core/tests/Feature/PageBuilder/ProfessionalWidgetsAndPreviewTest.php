<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('injects data-node-id and data-node-type only when previewMode is enabled', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $doc = [
        'schema_version' => 2,
        'sections' => [[
            'id' => 'hero_sec',
            'type' => 'section',
            'children' => [[
                'id' => 'title_1',
                'type' => 'heading',
                'settings' => ['text' => 'سلام دنیا', 'level' => 1],
            ]],
        ]],
    ];

    $public = $compiler->compile($doc);
    expect($public['html'])->not->toContain('data-node-id="hero_sec"');
    expect($public['html'])->not->toContain('data-node-id="title_1"');

    $preview = $compiler->compile($doc, previewMode: true);
    expect($preview['html'])->toContain('data-node-id="hero_sec"');
    expect($preview['html'])->toContain('data-node-type="section"');
    expect($preview['html'])->toContain('data-node-id="title_1"');
    expect($preview['html'])->toContain('data-node-type="heading"');
});

it('exposes structured options and section metadata on core widgets', function (): void {
    $registry = new BlockRegistry;
    $meta = collect($registry->toEditorMetadata())->keyBy('type');

    expect($meta['section']['settings_schema']['tag']['options'])->toBeArray()->not->toBeEmpty();
    expect($meta['container']['settings_schema']['layout']['options'])->toBeArray()->not->toBeEmpty();
    expect($meta['button']['settings_schema']['target']['options'])->toBeArray()->not->toBeEmpty();
    expect($meta['button']['settings_schema']['variant']['options'])->toBeArray()->not->toBeEmpty();
    expect($meta['heading']['settings_schema']['level']['options'])->toBeArray()->not->toBeEmpty();
});
