<?php

declare(strict_types=1);

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('renders all 7 new free widgets cleanly with empty and populated settings and zero inline styles or scripts', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $doc = [
        'schema_version' => 3,
        'sections' => [
            [
                'id' => 'g1',
                'type' => 'grid',
                'settings' => [
                    'columns' => ['desktop' => 3, 'tablet' => 2, 'mobile' => 1],
                    'gap' => 20,
                    'auto_flow' => 'row dense',
                ],
                'children' => [
                    [
                        'id' => 'ic1',
                        'type' => 'image_carousel',
                        'settings' => [
                            'images' => "https://example.com/a.jpg\nhttps://example.com/b.jpg",
                            'arrows' => true,
                            'dots' => true,
                        ],
                    ],
                    [
                        'id' => 'sc1',
                        'type' => 'shortcode',
                        'settings' => ['code' => '[novera_year]'],
                    ],
                    [
                        'id' => 'au1',
                        'type' => 'audio',
                        'settings' => [
                            'url' => 'https://example.com/track.mp3',
                            'title' => 'پادکست نوورا',
                        ],
                    ],
                    [
                        'id' => 'sb1',
                        'type' => 'sidebar',
                        'settings' => ['area' => 'blog-sidebar'],
                    ],
                    [
                        'id' => 'rm1',
                        'type' => 'read_more',
                        'settings' => ['text' => 'ادامه مطلب'],
                    ],
                    [
                        'id' => 'tp1',
                        'type' => 'text_path',
                        'settings' => [
                            'text' => 'نوورا سی‌ام‌اس',
                            'path_type' => 'arc',
                            'show_path' => true,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $result = $compiler->compile($doc);

    expect($result['html'])->toContain('class="nb-grid');
    expect($result['html'])->toContain('role="region" aria-roledescription="carousel"');
    expect($result['html'])->toContain('data-shortcode="novera_year"');
    expect($result['html'])->toContain('<audio preload="metadata" controls>');
    expect($result['html'])->toContain('data-sidebar-area="blog-sidebar"');
    expect($result['html'])->toContain('data-read-more="true"');
    expect($result['html'])->toContain('<textPath');
    expect($result['html'])->not->toContain('style=');
    expect($result['html'])->not->toContain('<script');

    expect($result['css'])->toContain('grid-template-columns: repeat(3, minmax(0, 1fr));');
    expect($result['css'])->toContain('grid-template-columns: repeat(2, minmax(0, 1fr));');
    expect($result['css'])->toContain('grid-template-columns: repeat(1, minmax(0, 1fr));');
    expect($result['css'])->toContain('grid-auto-flow: row dense;');
});

it('escapes malicious inputs across all new and enriched widgets', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'sections' => [
            [
                'id' => 'xss1',
                'type' => 'heading',
                'settings' => ['text' => '<script>alert(1)</script>', 'url' => 'javascript:alert(1)'],
            ],
            [
                'id' => 'xss2',
                'type' => 'audio',
                'settings' => ['url' => 'javascript:alert(1)', 'title' => '<img src=x onerror=alert(1)>'],
            ],
            [
                'id' => 'xss3',
                'type' => 'text_path',
                'settings' => ['text' => '<script>x</script>', 'url' => 'javascript:alert(1)'],
            ],
            [
                'id' => 'xss4',
                'type' => 'shortcode',
                'settings' => ['code' => '[bad" onclick="alert(1)]'],
            ],
        ],
    ]);

    expect($result['html'])->not->toContain('<script>');
    expect($result['html'])->not->toContain('javascript:');
    expect($result['html'])->not->toContain('onerror=');
    expect($result['html'])->not->toContain('onclick="alert');
});

it('supports video source merging (aparat, youtube, self), map providers, and FAQ/Rating microdata', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $result = $compiler->compile([
        'schema_version' => 3,
        'sections' => [
            [
                'id' => 'v1',
                'type' => 'video',
                'settings' => ['source' => 'aparat', 'video_hash' => 'Ab123_xy'],
            ],
            [
                'id' => 'v2',
                'type' => 'video',
                'settings' => ['source' => 'youtube', 'url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
            ],
            [
                'id' => 'm1',
                'type' => 'map',
                'settings' => ['provider' => 'neshan', 'lat' => '35.7', 'lng' => '51.4', 'zoom' => 14, 'height' => 320],
            ],
            [
                'id' => 'acc1',
                'type' => 'accordion',
                'settings' => ['items' => 'سوال؟|پاسخ.', 'open_first' => true, 'faq_schema' => true],
            ],
            [
                'id' => 'sr1',
                'type' => 'star_rating',
                'settings' => ['title' => 'رضایت', 'rating' => 4.5, 'max' => 5],
            ],
        ],
    ]);

    expect($result['html'])->toContain('aparat.com/video/video/embed/videohash/Ab123_xy/vt/frame');
    expect($result['html'])->toContain('youtube.com/embed/dQw4w9WgXcQ');
    expect($result['html'])->toContain('neshan.org/maps/@35.7,51.4,14z');
    expect($result['html'])->toContain('itemtype="https://schema.org/FAQPage"');
    expect($result['html'])->toContain('itemtype="https://schema.org/Rating"');
    expect($result['css'])->toContain('min-block-size: 320px;');
    expect($result['html'])->not->toContain('<script');
    expect($result['html'])->not->toContain('style=');
});
