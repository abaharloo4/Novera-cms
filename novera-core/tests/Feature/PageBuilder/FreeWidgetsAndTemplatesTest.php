<?php

declare(strict_types=1);

use App\PageBuilder\Actions\TemplateLibraryService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;

it('registers and safely compiles the full free Elementor-parity widget library', function (): void {
    $registry = new BlockRegistry;
    $compiler = new CompilerService($registry, new DocumentSchemaValidator);

    $expectedTypes = [
        'image_box',
        'icon_box',
        'accordion',
        'tabs',
        'toggle',
        'alert',
        'counter',
        'progress',
        'testimonial',
        'social_icons',
        'star_rating',
        'gallery',
        'map',
        'trust_badges',
        'menu_anchor',
    ];

    foreach ($expectedTypes as $type) {
        expect($registry->get($type))->not->toBeNull("Missing free block: {$type}");
    }

    $result = $compiler->compile([
        'schema_version' => 2,
        'sections' => [[
            'id' => 'lib_sec',
            'type' => 'section',
            'children' => [
                ['id' => 'ib1', 'type' => 'image_box', 'settings' => ['src' => 'https://novera.ir/a.jpg', 'title' => 'طراحی سریع', 'description' => 'توضیح کوتاه']],
                ['id' => 'icb1', 'type' => 'icon_box', 'settings' => ['icon' => '◆', 'title' => 'معماری تمیز', 'description' => 'ساختار ماژولار']],
                ['id' => 'acc1', 'type' => 'accordion', 'settings' => ['items' => "سوال اول|پاسخ اول\nسوال دوم|پاسخ دوم"]],
                ['id' => 'tab1', 'type' => 'tabs', 'settings' => ['items' => "تب اول|محتوای اول\nتب دوم|محتوای دوم"]],
                ['id' => 'tog1', 'type' => 'toggle', 'settings' => ['title' => 'جزئیات بیشتر', 'content' => 'متن داخلی']],
                ['id' => 'al1', 'type' => 'alert', 'settings' => ['title' => 'اطلاعیه', 'message' => 'نسخه جدید منتشر شد', 'variant' => 'info']],
                ['id' => 'cnt1', 'type' => 'counter', 'settings' => ['value' => '۱۲۰', 'suffix' => '+', 'label' => 'پروژه']],
                ['id' => 'prg1', 'type' => 'progress', 'settings' => ['title' => 'پیشرفت', 'percent' => 80]],
                ['id' => 'tst1', 'type' => 'testimonial', 'settings' => ['quote' => 'سریع و قابل اعتماد', 'author' => 'سارا کریمی', 'role' => 'مدیر محصول']],
                ['id' => 'soc1', 'type' => 'social_icons', 'settings' => ['items' => "تلگرام|https://t.me/novera\nشرور|javascript:alert(1)"]],
                ['id' => 'str1', 'type' => 'star_rating', 'settings' => ['rating' => 4.5, 'max' => 5]],
                ['id' => 'gal1', 'type' => 'gallery', 'settings' => ['images' => "https://novera.ir/1.jpg\njavascript:alert(1)", 'columns' => 2]],
                ['id' => 'map1', 'type' => 'map', 'settings' => ['address' => 'تهران', 'lat' => '35.6892', 'lng' => '51.3890']],
                ['id' => 'trb1', 'type' => 'trust_badges', 'settings' => ['enamad_url' => 'https://trustseal.enamad.ir/test', 'samandehi_url' => 'javascript:alert(1)']],
                ['id' => 'anc1', 'type' => 'menu_anchor', 'settings' => ['anchor_id' => 'pricing-section']],
            ],
        ]],
    ]);

    $html = $result['html'];
    expect($html)->toContain('nb-image-box');
    expect($html)->toContain('nb-icon-box');
    expect($html)->toContain('<details class="nb-accordion-item">');
    expect($html)->toContain('role="tablist"');
    expect($html)->toContain('nb-toggle');
    expect($html)->toContain('nb-alert');
    expect($html)->toContain('nb-counter');
    expect($html)->toContain('aria-valuenow="80"');
    expect($html)->toContain('nb-testimonial');
    expect($html)->toContain('nb-social-icons');
    expect($html)->toContain('nb-star-rating');
    expect($html)->toContain('nb-gallery');
    expect($html)->toContain('nb-map');
    expect($html)->toContain('nb-trust-badges');
    expect($html)->toContain('id="pricing-section"');
    expect($html)->not->toContain('javascript:');
});

it('saves, lists, exports, and safely imports templates via TemplateLibraryService', function (): void {
    $service = app(TemplateLibraryService::class);

    $saved = $service->save(
        title: 'هیرو صفحه فرود',
        type: 'section',
        payload: [
            'schema_version' => 1,
            'sections' => [[
                'id' => 'hero_tpl',
                'type' => 'section',
                'children' => [[
                    'id' => 'h1',
                    'type' => 'heading',
                    'settings' => ['text' => 'قالب آماده', 'level' => 1],
                ]],
            ]],
        ],
        locale: 'fa',
    );

    expect($saved->id)->toBeGreaterThan(0);
    expect($saved->schema_version)->toBe(3);

    $listed = $service->list(type: 'section', locale: 'fa');
    expect($listed)->toHaveCount(1);
    expect($listed->first()?->title)->toBe('هیرو صفحه فرود');

    $exportedJson = $service->exportJson($saved);
    $decoded = json_decode($exportedJson, true, 512, JSON_THROW_ON_ERROR);
    expect($decoded['novera_template_version'])->toBe(1);
    expect($decoded['type'])->toBe('section');

    $imported = $service->importJson($exportedJson);
    expect($imported->id)->not->toBe($saved->id);
    expect($imported->title)->toBe('هیرو صفحه فرود');
    expect($imported->schema_version)->toBe(3);
    expect($imported->json_payload['sections'][0]['children'][0]['settings']['text'])->toBe('قالب آماده');

    expect(fn () => $service->importJson('{bad-json'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $service->importJson(json_encode(['foo' => 'bar'], JSON_THROW_ON_ERROR)))->toThrow(InvalidArgumentException::class);
});
