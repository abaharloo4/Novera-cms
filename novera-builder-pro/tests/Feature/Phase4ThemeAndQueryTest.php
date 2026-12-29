<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Dynamic\QueryBuilderService;
use Novera\BuilderPro\ProPluginHooks;
use Novera\BuilderPro\ThemeBuilder\TemplateAssignmentResolver;

it('evaluates Elementor-style include/exclude rules and specificity scores in Theme Builder', function (): void {
    $resolver = new TemplateAssignmentResolver;

    $templates = [
        [
            'id' => 'hdr_global',
            'template_type' => 'header',
            'priority' => 10,
            'include' => ['entire_site'],
            'exclude' => ['singular:landing-clean'],
        ],
        [
            'id' => 'tpl_single_all',
            'template_type' => 'single',
            'priority' => 10,
            'include' => ['post_type:post'],
            'exclude' => [],
        ],
        [
            'id' => 'tpl_single_exact',
            'template_type' => 'single',
            'priority' => 10,
            'include' => ['singular:special-post'],
            'exclude' => [],
        ],
    ];

    expect($resolver->resolve($templates, 'header', ['slug' => 'about']))
        ->toBe(['template_id' => 'hdr_global', 'has_conflict' => false]);

    expect($resolver->resolve($templates, 'header', ['slug' => 'landing-clean']))
        ->toBe(['template_id' => null, 'has_conflict' => false]);

    expect($resolver->resolve($templates, 'single', ['post_type' => 'post', 'slug' => 'special-post']))
        ->toBe(['template_id' => 'tpl_single_exact', 'has_conflict' => false]);

    expect($resolver->resolve($templates, 'single', ['post_type' => 'post', 'slug' => 'regular']))
        ->toBe(['template_id' => 'tpl_single_all', 'has_conflict' => false]);
});

it('filters, sorts, paginates, and builds cache keys in QueryBuilderService', function (): void {
    $service = new QueryBuilderService;

    $dataset = [
        ['id' => 1, 'post_type' => 'post', 'title' => 'ب', 'terms' => ['news'], 'date' => '2026-01-01'],
        ['id' => 2, 'post_type' => 'post', 'title' => 'الف', 'terms' => ['news', 'tech'], 'date' => '2026-02-01'],
        ['id' => 3, 'post_type' => 'portfolio', 'title' => 'پ', 'terms' => ['tech'], 'date' => '2026-03-01'],
        ['id' => 4, 'post_type' => 'post', 'title' => 'ت', 'terms' => ['tech'], 'date' => '2026-04-01'],
    ];

    $page1 = $service->query($dataset, [
        'post_type' => 'post',
        'term' => 'tech',
        'orderby' => 'date',
        'order' => 'desc',
        'limit' => 1,
        'page' => 1,
    ]);

    expect($page1['total'])->toBe(2);
    expect($page1['total_pages'])->toBe(2);
    expect($page1['items'][0]['id'])->toBe(4);

    $page2 = $service->query($dataset, [
        'post_type' => 'post',
        'term' => 'tech',
        'orderby' => 'date',
        'order' => 'desc',
        'limit' => 1,
        'page' => 2,
    ]);

    expect($page2['items'][0]['id'])->toBe(2);

    $keyFa = $service->cacheKey(['post_type' => 'post'], locale: 'fa', page: 1, authenticated: false);
    $keyEn = $service->cacheKey(['post_type' => 'post'], locale: 'en', page: 1, authenticated: false);
    expect($keyFa)->not->toBe($keyEn);
});

it('resolves extended Pro dynamic tags safely with HTML escaping', function (): void {
    $bindings = new BindingResolver;
    $hooks = new ProPluginHooks(new DisplayConditionEvaluator, $bindings);

    $html = $hooks->renderDynamicSlot('', 'slot_1', [
        'type' => 'pro.call_to_action',
        'settings' => ['label' => 'ادامه', 'url' => '/post'],
        'bindings' => ['title' => 'post.date_jalali'],
    ], [
        'post_date_jalali' => '۱۴۰۵/۱۰/۰۷',
    ]);

    expect($html)->toContain('۱۴۰۵/۱۰/۰۷');
    expect($bindings->resolve(['$bind' => 'archive.title'], ['archive_title' => '<b>اخبار</b>']))
        ->not->toContain('<b>');
});
