<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\BuilderSettingsSchema;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('defines typed three-level builder settings with secret flags and safe site normalization', function (): void {
    $pluginSchema = BuilderSettingsSchema::pluginSchema();

    expect($pluginSchema)->toHaveKeys(['general', 'integrations', 'advanced', 'performance']);
    expect($pluginSchema['integrations']['captcha_secret_key']['secret'])->toBeTrue();
    expect($pluginSchema['integrations']['neshan_api_key']['secret'])->toBeTrue();
    expect($pluginSchema['general']['enabled_post_types']['secret'])->toBeFalse();

    $siteDefaults = BuilderSettingsSchema::siteDefaults();
    expect($siteDefaults['fonts']['fa'])->toBe('Post');
    expect($siteDefaults['breakpoints'])->toBe(['tablet' => 1024, 'mobile' => 767]);

    $normalized = BuilderSettingsSchema::normalizeSiteMeta([
        'tokens' => [
            'primary' => '#123456',
            'bad key!' => '#ffffff',
            'brand_teal' => '#00a896',
            'evil' => 'red; }</style><script>alert(1)',
        ],
        'breakpoints' => ['tablet' => 900, 'mobile' => 1200],
        'page_settings' => ['layout' => 'canvas', 'hide_title' => 1],
    ]);

    expect($normalized['tokens'])->toHaveKey('primary', '#123456');
    expect($normalized['tokens'])->toHaveKey('brand_teal', '#00a896');
    expect($normalized['tokens'])->not->toHaveKey('bad key!');
    expect($normalized['tokens']['evil'])->not->toContain('</style>');
    expect($normalized['breakpoints']['tablet'])->toBe(900);
    expect($normalized['breakpoints']['mobile'])->toBe(899);
    expect($normalized['page_settings']['layout'])->toBe('canvas');
    expect($normalized['page_settings']['hide_title'])->toBeTrue();
});

it('propagates global and custom color tokens, typography, buttons, layout gap, and breakpoints to compiled CSS', function (): void {
    $compiler = new CompilerService(new BlockRegistry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'meta' => [
            'tokens' => [
                'primary' => '#112233',
                'brand_teal' => '#00a896',
            ],
            'fonts' => [
                'fa' => 'Estedad',
                'base_size' => 17,
                'line_height' => 1.8,
            ],
            'typography' => [
                'link_color' => '#00a896',
            ],
            'buttons' => [
                'radius' => 14,
                'pad_x' => 28,
                'pad_y' => 12,
            ],
            'layout' => [
                'container_width' => 1320,
                'widget_gap' => 32,
            ],
            'breakpoints' => [
                'tablet' => 960,
                'mobile' => 640,
            ],
        ],
        'sections' => [[
            'id' => 'hero',
            'type' => 'container',
            'style' => [
                'background' => ['$global' => 'color.brand_teal'],
                'color' => ['$global' => 'color.primary'],
                'padding_block' => ['desktop' => 48, 'mobile' => 24],
            ],
            'children' => [],
        ]],
    ]);

    $css = $result['css'];
    expect($css)->toContain('--nv-color-primary: #112233;');
    expect($css)->toContain('--nv-color-brand_teal: #00a896;');
    expect($css)->toContain('--nv-link-color: #00a896;');
    expect($css)->toContain('--nv-btn-radius: 14px;');
    expect($css)->toContain('--nv-btn-pad-x: 28px;');
    expect($css)->toContain('--nv-btn-pad-y: 12px;');
    expect($css)->toContain('--nv-container-width: 1320px;');
    expect($css)->toContain('--nv-widget-gap: 32px;');
    expect($css)->toContain('background-color: var(--nv-color-brand_teal);');
    expect($css)->toContain('color: var(--nv-color-primary);');
    expect($css)->toContain('@media (max-width: 640px)');
});
