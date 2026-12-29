<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\ControlSchema;
use App\PageBuilder\Domain\DocumentMigrator;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\PageBuilder\Domain\WidgetDefinition;

it('migrates v1 and v2 documents to schema_version 3 with sanitized classes idempotently', function (): void {
    $migrator = new DocumentMigrator;

    $v2 = [
        'schema_version' => 2,
        'type' => 'page',
        'meta' => ['breakpoints' => ['tablet' => 960, 'mobile' => 640]],
        'sections' => [[
            'id' => 's1',
            'type' => 'container',
            'classes' => ['hero-box', 'bad class!', '<script>', 'hero-box'],
            'settings' => [],
            'style' => [],
            'children' => [],
        ]],
    ];

    $v3 = $migrator->migrate($v2);

    expect($v3['schema_version'])->toBe(3);
    expect($v3['sections'][0]['classes'])->toBe(['hero-box']);
    expect($migrator->migrate($v3))->toBe($v3);
});

it('registers all 37 core blocks as full WidgetDefinition with structured controls', function (): void {
    $registry = new BlockRegistry;
    $widgets = $registry->allWidgets();

    expect(count($widgets))->toBe(37);

    foreach ($registry->toEditorMetadata() as $meta) {
        expect($meta)->toHaveKeys([
            'type',
            'label',
            'category',
            'icon',
            'keywords',
            'tier',
            'schema_version',
            'version',
            'is_dynamic',
            'parts',
            'supports',
            'assets',
            'elementor_type',
            'controls',
            'settings_schema',
        ]);
        expect($meta['tier'])->toBe('free');
        expect($meta['controls'])->toBeArray();
        foreach ($meta['controls'] as $controlKey => $control) {
            expect($control)->toBeArray("Control [{$controlKey}] on [{$meta['type']}] must be structured array");
            expect($control['type'])->toBeIn(ControlSchema::ALLOWED_TYPES);
            expect($control['tab'])->toBeIn(['content', 'style', 'advanced']);
        }
    }
});

it('normalizes legacy shorthand Pro schemas into structured controls', function (): void {
    $normalized = ControlSchema::normalize([
        'columns' => 'int',
        'autoplay' => 'bool',
        'title' => 'string',
        'description' => 'text',
        'cta_url' => 'url',
    ]);

    expect($normalized['columns']['type'])->toBe('number');
    expect($normalized['columns']['default'])->toBe(0);
    expect($normalized['autoplay']['type'])->toBe('toggle');
    expect($normalized['autoplay']['default'])->toBeFalse();
    expect($normalized['title']['type'])->toBe('text');
    expect($normalized['description']['type'])->toBe('textarea');
    expect($normalized['cta_url']['type'])->toBe('url');
});

it('compiles Size, Box, $global, custom widget selectors, and dynamic breakpoints', function (): void {
    $registry = new BlockRegistry;
    $registry->registerWidget(new WidgetDefinition(
        type: 'custom_card',
        label: 'کارت سفارشی',
        category: 'basic',
        icon: 'square',
        keywords: ['card'],
        tier: WidgetDefinition::TIER_FREE,
        isDynamic: false,
        controls: ControlSchema::normalize([
            'accent' => [
                'type' => 'color',
                'tab' => 'style',
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .nb-card-title' => 'color: {{VALUE}}',
                    '{{WRAPPER}} .nb-card-bad' => 'letter-spacing: 5px',
                ],
            ],
        ]),
        parts: ['title' => '.nb-card-title'],
        supports: [],
        renderer: static fn (array $s, string $c, string $class): string => "<div class=\"nb-card {$class}\"><h3 class=\"nb-card-title\">تست</h3></div>",
    ));

    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'meta' => [
            'breakpoints' => ['tablet' => 980, 'mobile' => 600],
        ],
        'sections' => [[
            'id' => 'c1',
            'type' => 'container',
            'classes' => ['card-shell'],
            'style' => [
                'color' => ['$global' => 'color.primary'],
                'font_size' => ['size' => 1.5, 'unit' => 'rem'],
                'padding' => [
                    'block_start' => 16,
                    'inline_end' => 24,
                    'block_end' => 16,
                    'inline_start' => 24,
                    'unit' => 'px',
                    'linked' => false,
                ],
                'gap' => ['desktop' => 24, 'mobile' => 12],
            ],
            'children' => [[
                'id' => 'w1',
                'type' => 'custom_card',
                'settings' => ['accent' => '#6658E8'],
            ]],
        ]],
    ]);

    expect($result['html'])->toContain('card-shell');
    expect($result['css'])->toContain('color: var(--nv-color-primary);');
    expect($result['css'])->toContain('font-size: 1.5rem;');
    expect($result['css'])->toContain('padding-block-start: 16px;');
    expect($result['css'])->toContain('padding-inline-end: 24px;');
    expect($result['css'])->toContain('.nb-n-w1 .nb-card-title { color: #6658E8; }');
    expect($result['css'])->not->toContain('letter-spacing');
    expect($result['css'])->toContain('@media (max-width: 600px)');
});

it('renders progress bar without inline style attribute for CSP compliance', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'sections' => [[
            'id' => 'p1',
            'type' => 'progress',
            'settings' => ['title' => 'پیشرفت', 'percent' => 75],
        ]],
    ]);

    expect($result['html'])->not->toContain('style=');
    expect($result['css'])->toContain('.nb-n-p1 .nb-progress-fill { inline-size: 75%; }');
});

it('compiles safe transform/opacity entrance motion respecting prefers-reduced-motion', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'sections' => [[
            'id' => 'm1',
            'type' => 'container',
            'motion' => ['entrance' => 'slide-up', 'duration' => 500, 'delay' => 100],
            'children' => [],
        ]],
    ]);

    expect($result['css'])->toContain('animation-name: nv-slide-up;');
    expect($result['css'])->toContain('animation-duration: 500ms;');
    expect($result['css'])->toContain('animation-delay: 100ms;');
    expect($result['css'])->toContain('prefers-reduced-motion: reduce');
});
