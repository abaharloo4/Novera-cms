<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('emits sanitized global :root tokens and allowlisted font variables in compiled CSS', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'meta' => [
            'tokens' => [
                'primary' => '#6658E8',
                'secondary' => '#252C3A',
                'accent' => '#C7F36B',
                'bg' => '#F4F6FA',
                'surface' => '#FFFFFF',
                'text' => '#111521',
                'border' => '#D5DCE6',
            ],
            'fonts' => [
                'fa' => 'Estedad',
                'en' => 'Space Grotesk',
                'mono' => 'IBM Plex Mono',
                'base_size' => 16,
                'line_height' => '1.7',
            ],
            'layout' => [
                'container_width' => 1280,
                'btn_radius' => 8,
            ],
        ],
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [[
                'id' => 'h1',
                'type' => 'heading',
                'settings' => ['text' => 'سلام نوورا', 'level' => 1],
            ]],
        ]],
    ]);

    expect($result['css'])->toContain(':root {');
    expect($result['css'])->toContain('--nv-color-primary: #6658E8;');
    expect($result['css'])->toContain('--nv-color-accent: #C7F36B;');
    expect($result['css'])->toContain('--nv-font-fa: Estedad;');
    expect($result['css'])->toContain('--nv-font-en: Space Grotesk;');
    expect($result['css'])->toContain('--nv-font-mono: IBM Plex Mono;');
    expect($result['css'])->toContain('--nv-text-base: 16px;');
    expect($result['css'])->toContain('--nv-line-height-base: 1.7;');
    expect($result['css'])->toContain('--nv-container-width: 1280px;');
    expect($result['css'])->toContain('--nv-btn-radius: 8px;');
    expect($result['css'])->not->toContain('letter-spacing');
});

it('strips unsafe font families and malicious token values', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'meta' => [
            'tokens' => [
                'primary' => 'red; background: url(javascript:alert(1))',
                'bad_key!' => '#000000',
            ],
            'fonts' => [
                'fa' => 'EvilFont; @import url(https://evil.test)',
                'en' => 'UnknownFont',
            ],
        ],
        'sections' => [],
    ]);

    expect($result['css'])->not->toContain('javascript:');
    expect($result['css'])->not->toContain('@import');
    expect($result['css'])->not->toContain('EvilFont');
    expect($result['css'])->not->toContain('UnknownFont');
    expect($result['css'])->not->toContain('bad_key!');
});
