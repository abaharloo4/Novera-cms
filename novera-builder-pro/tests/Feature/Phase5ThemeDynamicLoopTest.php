<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Dynamic\QueryBuilderService;
use Novera\BuilderPro\ProPluginHooks;
use Novera\BuilderPro\ThemeBuilder\TemplateAssignmentResolver;

it('matches author, date, search, 404, and archive rules in TemplateAssignmentResolver', function (): void {
    $resolver = new TemplateAssignmentResolver;
    $templates = [
        ['id' => 'tpl_all', 'template_type' => 'archive', 'priority' => 10, 'include' => ['entire_site']],
        ['id' => 'tpl_author', 'template_type' => 'archive', 'priority' => 10, 'include' => ['author:ali']],
        ['id' => 'tpl_date', 'template_type' => 'archive', 'priority' => 10, 'include' => ['date:2026-12']],
        ['id' => 'tpl_search', 'template_type' => 'search', 'priority' => 10, 'include' => ['is_search']],
        ['id' => 'tpl_404', 'template_type' => '404', 'priority' => 10, 'include' => ['is_404']],
    ];

    expect($resolver->resolve($templates, 'archive', ['author_slug' => 'ali'])['template_id'])->toBe('tpl_author');
    expect($resolver->resolve($templates, 'archive', ['date' => '2026-12-29'])['template_id'])->toBe('tpl_date');
    expect($resolver->resolve($templates, 'search', ['is_search' => true])['template_id'])->toBe('tpl_search');
    expect($resolver->resolve($templates, '404', ['is_404' => true])['template_id'])->toBe('tpl_404');
});

it('supports before, after, date_format, and allowlisted request params in BindingResolver', function (): void {
    $bindings = new BindingResolver;
    new ProPluginHooks(new DisplayConditionEvaluator, $bindings);

    expect($bindings->resolve([
        '$bind' => 'author.name',
        'before' => 'نویسنده: ',
        'after' => ' | نوورا',
    ], ['author_name' => 'امیر']))->toBe('نویسنده: امیر | نوورا');

    expect($bindings->resolve([
        '$bind' => 'post.date_jalali',
        'date_format' => 'Y/m/d',
    ], ['post_date_jalali' => '2026-12-29']))->toBe('2026/12/29');

    expect($bindings->resolve([
        '$bind' => 'request.param',
        'fallback' => 'none',
    ], ['request_param_key' => 'q', 'request_params' => ['q' => '<script>x</script>']]))->toBe('&lt;script&gt;x&lt;/script&gt;');

    expect($bindings->resolve([
        '$bind' => 'request.param',
        'fallback' => 'blocked',
    ], ['request_param_key' => 'token', 'request_params' => ['token' => 'secret']]))->toBe('blocked');
});

it('supports include/exclude filters, sticky_first, offset pagination, and alternate loop templates', function (): void {
    $query = new QueryBuilderService;
    $entries = [
        ['id' => 1, 'post_type' => 'post', 'terms' => ['news'], 'author' => '1', 'date' => '2026-12-01', 'sticky' => false],
        ['id' => 2, 'post_type' => 'post', 'terms' => ['news'], 'author' => '2', 'date' => '2026-12-02', 'sticky' => true],
        ['id' => 3, 'post_type' => 'post', 'terms' => ['ads'], 'author' => '1', 'date' => '2026-12-03', 'sticky' => false],
        ['id' => 4, 'post_type' => 'post', 'terms' => ['news'], 'author' => '1', 'date' => '2026-12-04', 'sticky' => false],
    ];

    $res = $query->query($entries, [
        'exclude_terms' => ['ads'],
        'exclude_ids' => [1],
        'sticky_first' => true,
        'limit' => 2,
        'page' => 1,
    ]);

    expect($res['total'])->toBe(2);
    expect($res['items'][0]['id'])->toBe(2);
    expect($res['items'][1]['id'])->toBe(4);

    $withOffset = $query->query($entries, [
        'orderby' => 'id',
        'order' => 'asc',
        'offset' => 1,
        'limit' => 2,
        'page' => 2,
    ]);
    expect($withOffset['total'])->toBe(3);
    expect($withOffset['total_pages'])->toBe(2);
    expect($withOffset['items'][0]['id'])->toBe(4);

    expect($query->resolveAlternateTemplate(3, [3 => 'tpl_wide'], 'tpl_default'))->toBe('tpl_wide');
    expect($query->resolveAlternateTemplate(1, [3 => 'tpl_wide'], 'tpl_default'))->toBe('tpl_default');
});

it('evaluates allowlisted url_param and dynamic display conditions', function (): void {
    $evaluator = new DisplayConditionEvaluator;

    expect($evaluator->shouldRender(
        ['type' => 'url_param', 'key' => 'ref', 'value' => 'partner'],
        ['request_params' => ['ref' => 'partner']],
    ))->toBeTrue();

    expect($evaluator->shouldRender(
        ['type' => 'url_param', 'key' => 'secret_key', 'value' => 'x'],
        ['request_params' => ['secret_key' => 'x']],
    ))->toBeFalse();

    expect($evaluator->shouldRender(
        ['type' => 'dynamic', 'key' => 'plan', 'value' => 'pro'],
        ['dynamic' => ['plan' => 'pro']],
    ))->toBeTrue();
});
