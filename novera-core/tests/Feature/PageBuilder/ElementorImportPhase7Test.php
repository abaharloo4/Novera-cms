<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\PageBuilder\Domain\ElementorJsonImporter;

it('converts Elementor sections, columns, widgets, empty settings, responsive, hover, globals, and dynamic tags', function (): void {
    $registry = new BlockRegistry;
    $importer = new ElementorJsonImporter($registry);

    $payload = [
        'title' => 'صفحه فرود المنتور',
        'type' => 'page',
        'version' => '0.4',
        'page_settings' => ['hide_title' => 'yes'],
        'content' => [[
            'id' => 'sec1',
            'elType' => 'section',
            'settings' => [],
            'elements' => [[
                'id' => 'col1',
                'elType' => 'column',
                'settings' => [
                    '_column_size' => 50,
                    'padding' => ['top' => '10', 'right' => '20', 'bottom' => '30', 'left' => '40', 'unit' => 'px', 'isLinked' => false],
                ],
                'elements' => [
                    [
                        'id' => 'h1',
                        'elType' => 'widget',
                        'widgetType' => 'heading',
                        'settings' => [
                            'title' => 'سلام نوورا',
                            'header_size' => 'h1',
                            'color' => '#111521',
                            'color_tablet' => '#252C3A',
                            'color_hover' => '#6658E8',
                            '__globals__' => ['background' => 'globals/colors?id=primary'],
                            '__dynamic__' => ['text' => '[elementor-tag id="abc" name="post-title" settings="%7B%7D"]'],
                        ],
                        'elements' => [],
                    ],
                    [
                        'id' => 'unk1',
                        'elType' => 'widget',
                        'widgetType' => 'thirdparty-magic-widget',
                        'settings' => ['foo' => 'bar'],
                        'elements' => [],
                    ],
                ],
            ]],
        ]],
    ];

    $rtl = $importer->convert($payload, sourceDir: 'rtl');
    expect($rtl['document']['schema_version'])->toBe(3);
    expect($rtl['document']['meta']['page_settings']['hide_title'])->toBeTrue();
    expect($rtl['report']['converted'])->toBe(3);
    expect($rtl['report']['unsupported'])->toBe(1);

    $col = $rtl['document']['sections'][0]['children'][0];
    expect($col['style']['inline_size'])->toBe(['size' => 50.0, 'unit' => '%']);
    // In RTL, right -> inline_start, left -> inline_end
    expect($col['style']['padding']['inline_start'])->toBe('20');
    expect($col['style']['padding']['inline_end'])->toBe('40');

    $ltr = $importer->convert($payload, sourceDir: 'ltr');
    $ltrCol = $ltr['document']['sections'][0]['children'][0];
    // In LTR, left -> inline_start, right -> inline_end
    expect($ltrCol['style']['padding']['inline_start'])->toBe('40');
    expect($ltrCol['style']['padding']['inline_end'])->toBe('20');

    $heading = $col['children'][0];
    expect($heading['type'])->toBe('heading');
    expect($heading['settings']['text'])->toBe('سلام نوورا');
    expect($heading['settings']['level'])->toBe('1');
    expect($heading['style']['color'])->toBe(['desktop' => '#111521', 'tablet' => '#252C3A']);
    expect($heading['style']['hover']['color'])->toBe('#6658E8');
    expect($heading['style']['background'])->toBe(['$global' => 'color.primary']);
    expect($heading['bindings']['text'])->toBe('post.title');

    $unknown = $col['children'][1];
    expect($unknown['type'])->toBe('unsupported');
    expect($unknown['meta']['original_elementor']['widgetType'])->toBe('thirdparty-magic-widget');
});

it('hides unsupported nodes on public site and shows warning box in editor preview', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $doc = [
        'schema_version' => 3,
        'sections' => [[
            'id' => 'u1',
            'type' => 'unsupported',
            'meta' => ['original_elementor' => ['widgetType' => 'addon-xyz']],
        ]],
    ];

    expect($compiler->compile($doc, previewMode: false)['html'])->toBe('');
    expect($compiler->compile($doc, previewMode: true)['html'])->toContain('data-node-type="unsupported"');
});

it('rejects invalid JSON, zip slip paths, excessive depth, and sanitizes malicious inputs', function (): void {
    $importer = new ElementorJsonImporter(new BlockRegistry);

    expect(fn () => $importer->convert('{bad-json'))->toThrow(InvalidArgumentException::class);
    expect(fn () => ElementorJsonImporter::assertSafeZipEntryName('../evil.json'))->toThrow(InvalidArgumentException::class);
    expect(fn () => ElementorJsonImporter::assertSafeZipEntryName('/etc/passwd'))->toThrow(InvalidArgumentException::class);
    ElementorJsonImporter::assertSafeZipEntryName('templates/hero.json');

    $deep = ['id' => 'leaf', 'elType' => 'container', 'settings' => [], 'elements' => []];
    for ($i = 0; $i < 13; $i++) {
        $deep = ['id' => "d{$i}", 'elType' => 'container', 'settings' => [], 'elements' => [$deep]];
    }
    expect(fn () => $importer->convert(['content' => [$deep]]))->toThrow(InvalidArgumentException::class);

    $sanitized = $importer->convert([
        'content' => [[
            'id' => 'b1',
            'elType' => 'widget',
            'widgetType' => 'button',
            'settings' => [
                'text' => 'کلیک',
                'link' => ['url' => 'javascript:alert(1)'],
                'custom_css' => 'selector { color: red; } @import url(https://evil.test/x.css); </style>',
            ],
            'elements' => [],
        ]],
    ], allowCustomCss: true);

    $btn = $sanitized['document']['sections'][0];
    expect($btn['settings']['url'])->toBe('#');
    expect($btn['meta']['custom_css'])->not->toContain('@import');
    expect($btn['meta']['custom_css'])->not->toContain('</style>');
});
