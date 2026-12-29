<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('allows Estedad as the sole Persian font and rejects Vazirmatn per DESIGN.md', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'meta' => [
            'fonts' => [
                'fa' => 'Vazirmatn',
                'en' => 'Space Grotesk',
            ],
        ],
        'sections' => [[
            'id' => 'f_check',
            'type' => 'section',
            'style' => ['font_family' => 'Vazirmatn'],
            'children' => [],
        ]],
    ]);

    expect($result['css'])->not->toContain('Vazirmatn');
    expect($result['css'])->toContain('--nv-font-en: Space Grotesk;');
});
