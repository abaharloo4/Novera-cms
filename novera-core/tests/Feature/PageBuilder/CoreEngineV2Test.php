<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentMigrator;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('migrates schema_version 1 documents to version 2 idempotently without losing data', function (): void {
    $migrator = new DocumentMigrator;

    $v1 = [
        'schema_version' => 1,
        'type' => 'page',
        'meta' => ['title_override' => 'صفحه فرود'],
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'settings' => ['tag' => 'section'],
            'style' => ['background' => '#F4F6FA'],
            'children' => [[
                'id' => 'h1',
                'type' => 'heading',
                'settings' => ['text' => 'سلام نوورا', 'level' => 1],
                'style' => ['color' => '#111521'],
                'bindings' => ['text' => 'site.name'],
                'conditions' => ['type' => 'locale', 'value' => 'fa'],
                'children' => [],
            ]],
        ]],
    ];

    $v2 = $migrator->migrate($v1);

    expect($v2['schema_version'])->toBe(3);
    expect($v2['meta'])->toMatchArray(['title_override' => 'صفحه فرود']);

    $section = $v2['sections'][0];
    expect($section['label'])->toBe('');
    expect($section['locked'])->toBeFalse();
    expect($section['hidden'])->toBeFalse();
    expect($section['classes'])->toBe([]);
    expect($section['visibility'])->toBe(['desktop' => true, 'tablet' => true, 'mobile' => true]);
    expect($section['motion'])->toBe([]);
    expect($section['meta'])->toBe([]);

    $heading = $section['children'][0];
    expect($heading['settings']['text'])->toBe('سلام نوورا');
    expect($heading['bindings'])->toBe(['text' => 'site.name']);
    expect($heading['conditions'])->toBe(['type' => 'locale', 'value' => 'fa']);

    expect($migrator->migrate($v2))->toBe($v2);
});

it('rejects unsupported document schema versions in DocumentMigrator', function (): void {
    $migrator = new DocumentMigrator;

    expect(fn () => $migrator->migrate(['schema_version' => 99, 'sections' => []]))
        ->toThrow(InvalidArgumentException::class);
});

it('compiles full logical layout, 4-sided spacing, typography, background, border, shadow, and pseudo states', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'sections' => [[
            'id' => 'sec_main',
            'type' => 'section',
            'style' => [
                'display' => 'flex',
                'flex_direction' => ['desktop' => 'row', 'mobile' => 'column'],
                'flex_wrap' => 'wrap',
                'justify_content' => 'space-between',
                'align_items' => 'center',
                'row_gap' => 16,
                'column_gap' => 24,
                'max_inline_size' => '1280px',
                'min_block_size' => 320,
                'overflow' => 'hidden',
                'padding_block_start' => 48,
                'padding_block_end' => 32,
                'padding_inline_start' => 24,
                'padding_inline_end' => 24,
                'margin_block_start' => 12,
                'margin_block_end' => 20,
                'font_family' => 'Estedad',
                'font_weight' => 700,
                'line_height' => '1.7',
                'text_decoration' => 'none',
                'letter_spacing' => '4px',
                'background_gradient' => 'linear-gradient(135deg, #111521, #252C3A)',
                'background_size' => 'cover',
                'background_position' => 'center',
                'background_repeat' => 'no-repeat',
                'border_width' => '1px',
                'border_style' => 'solid',
                'border_color' => '#D5DCE6',
                'box_shadow' => '0 8px 24px rgba(17,21,33,0.12)',
                'opacity' => '0.95',
                'transition' => 'all 200ms ease',
                'transform' => 'translateY(0)',
                'z_index' => 10,
                'position' => 'sticky',
                'hover' => ['background' => '#252C3A', 'opacity' => '1'],
                'active' => ['transform' => 'scale(0.98)'],
                'focus' => ['border_color' => '#6658E8'],
            ],
            'children' => [[
                'id' => 'btn_bad_pos',
                'type' => 'button',
                'settings' => ['label' => 'کلیک', 'url' => '/go'],
                'style' => [
                    'position' => 'fixed',
                    'letter_spacing' => '0.2em',
                ],
            ]],
        ]],
    ]);

    $css = $result['css'];

    expect($css)->toContain('display: flex;');
    expect($css)->toContain('flex-direction: row;');
    expect($css)->toContain('flex-wrap: wrap;');
    expect($css)->toContain('justify-content: space-between;');
    expect($css)->toContain('align-items: center;');
    expect($css)->toContain('row-gap: 16px;');
    expect($css)->toContain('column-gap: 24px;');
    expect($css)->toContain('max-inline-size: 1280px;');
    expect($css)->toContain('min-block-size: 320px;');
    expect($css)->toContain('overflow: hidden;');
    expect($css)->toContain('padding-block-start: 48px;');
    expect($css)->toContain('padding-inline-start: 24px;');
    expect($css)->toContain('margin-block-start: 12px;');
    expect($css)->toContain('font-family: Estedad;');
    expect($css)->toContain('font-weight: 700;');
    expect($css)->toContain('line-height: 1.7;');
    expect($css)->toContain('background-image: linear-gradient(135deg, #111521, #252C3A);');
    expect($css)->toContain('border-width: 1px;');
    expect($css)->toContain('border-style: solid;');
    expect($css)->toContain('border-color: #D5DCE6;');
    expect($css)->toContain('box-shadow: 0 8px 24px rgba(17,21,33,0.12);');
    expect($css)->toContain('opacity: 0.95;');
    expect($css)->toContain('transition: all 200ms ease;');
    expect($css)->toContain('z-index: 10;');
    expect($css)->toContain('position: sticky;');
    expect($css)->toContain('.nb-n-sec_main:hover { background-color: #252C3A; opacity: 1; }');
    expect($css)->toContain('.nb-n-sec_main:active { transform: scale(0.98); }');
    expect($css)->toContain('.nb-n-sec_main:focus-visible { border-color: #6658E8; }');
    expect($css)->toContain('@media (max-width: 767px)');
    expect($css)->toContain('flex-direction: column;');

    // Persian script integrity & layout safety invariants
    expect($css)->not->toContain('letter-spacing');
    expect($css)->not->toContain('position: fixed');
});

it('emits responsive visibility hide classes only when nodes hide on a breakpoint', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'sections' => [[
            'id' => 'vis_sec',
            'type' => 'section',
            'visibility' => ['desktop' => true, 'tablet' => false, 'mobile' => false],
            'children' => [[
                'id' => 'only_desk',
                'type' => 'heading',
                'settings' => ['text' => 'فقط دسکتاپ', 'level' => 2],
            ]],
        ]],
    ]);

    expect($result['html'])->toContain('nb-hide-tablet');
    expect($result['html'])->toContain('nb-hide-mobile');
    expect($result['html'])->not->toContain('nb-hide-desktop');
    expect($result['css'])->toContain('.nb-hide-tablet');
    expect($result['css'])->toContain('.nb-hide-mobile');
});

it('scopes and sanitizes custom_css only when explicitly allowed and sanitizes custom_classes/id', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $doc = [
        'schema_version' => 2,
        'sections' => [[
            'id' => 'custom_s1',
            'type' => 'section',
            'meta' => [
                'custom_css_id' => 'hero" onclick="alert(1)',
                'custom_classes' => 'hero-box bad!class <script>',
                'custom_css' => "selector { color: #111521; } @import url(https://evil.test/x.css); selector:hover { background: expression(alert(1)); }</style>",
            ],
            'children' => [],
        ]],
    ];

    $withoutFlag = $compiler->compile($doc);
    expect($withoutFlag['css'])->not->toContain('custom_s1 { color: #111521; }');
    expect($withoutFlag['css'])->not->toContain('@import');
    expect($withoutFlag['css'])->not->toContain('expression(');
    expect($withoutFlag['css'])->not->toContain('</style>');

    $withFlag = $compiler->compile($doc, allowCustomCss: true);
    expect($withFlag['css'])->toContain('.nb-n-custom_s1');
    expect($withFlag['css'])->toContain('color: #111521');
    expect($withFlag['css'])->not->toContain('@import');
    expect($withFlag['css'])->not->toContain('expression(');
    expect($withFlag['css'])->not->toContain('javascript:');
    expect($withFlag['css'])->not->toContain('</style>');
});

it('blocks unsafe background_image urls and unapproved font families', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 2,
        'sections' => [[
            'id' => 'safe_bg',
            'type' => 'section',
            'style' => [
                'background_image' => 'javascript:alert(1)',
                'font_family' => 'Comic Sans MS; background: red',
            ],
            'children' => [],
        ]],
    ]);

    expect($result['css'])->not->toContain('javascript:');
    expect($result['css'])->not->toContain('Comic Sans');
    expect($result['css'])->not->toContain('background: red');
});
