<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\License\ProKeyRing;
use Novera\BuilderPro\ProPluginHooks;

it('loads non-empty public key ring for license verification (T07-03)', function (): void {
    $keys = ProKeyRing::keys();
    expect($keys)->not->toBeEmpty();
});

it('renders pro.posts_grid with recent_posts context and escapes HTML safely (T07-01)', function (): void {
    $hooks = new ProPluginHooks(new DisplayConditionEvaluator, new BindingResolver);

    $html = $hooks->renderDynamicSlot(
        currentHtml: '',
        slotId: 'grid1',
        slotMeta: ['type' => 'pro.posts_grid', 'settings' => ['columns' => 2]],
        context: [
            'recent_posts' => [
                ['title' => 'مقاله اول', 'url' => '/post/first', 'excerpt' => '<script>xss</script>خلاصه'],
            ],
        ],
    );

    expect($html)->toContain('مقاله اول');
    expect($html)->toContain('/post/first');
    expect($html)->not->toContain('<script>');
});

it('registers builder.render.slot before checking edit license so expired sites keep rendering (T07-03)', function (): void {
    $source = (string) file_get_contents(dirname(__DIR__, 2).'/bootstrap/BuilderProServiceProvider.php');
    $renderPos = strpos($source, "addFilter(\n            'builder.render.slot'");
    $licensePos = strpos($source, 'if (! $this->isProLicensed())');

    expect($renderPos)->not->toBeFalse();
    expect($licensePos)->not->toBeFalse();
    expect($renderPos)->toBeLessThan($licensePos);
});

it('renders pro.form with action and CSRF token, TOC anchors, tabs, countdown, and zero inline styles (T07-02)', function (): void {
    $hooks = new ProPluginHooks(new DisplayConditionEvaluator, new BindingResolver);

    $form = $hooks->renderDynamicSlot('', 'f1', [
        'type' => 'pro.form',
        'settings' => ['action' => '/contact/submit', 'title' => 'تماس', 'submit_label' => 'ارسال پیام'],
    ], ['csrf_token' => 'tok_123']);
    expect($form)->toContain('action="/contact/submit"');
    expect($form)->toContain('name="_token" value="tok_123"');
    expect($form)->not->toContain('style="');

    $toc = $hooks->renderDynamicSlot('', 't1', [
        'type' => 'pro.table_of_contents',
        'settings' => ['title' => 'فهرست'],
    ], ['headings' => [['id' => 'sec-1', 'text' => 'بخش اول']]]);
    expect($toc)->toContain('href="#sec-1"')->toContain('بخش اول');
    expect($toc)->not->toContain('style="');

    $tabs = $hooks->renderDynamicSlot('', 'tb1', [
        'type' => 'pro.tabs',
        'settings' => ['items' => "تب اول|محتوای اول\nتب دوم|محتوای دوم"],
    ], []);
    expect($tabs)->toContain('role="tablist"')->toContain('role="tabpanel"');
    expect($tabs)->not->toContain('style="');

    $countdown = $hooks->renderDynamicSlot('', 'c1', [
        'type' => 'pro.countdown',
        'settings' => ['target_date' => '2027-01-01T00:00:00Z', 'label' => 'تا شروع'],
    ], []);
    expect($countdown)->toContain('data-nv-countdown')->toContain('<time datetime="2027-01-01T00:00:00Z"');
    expect($countdown)->not->toContain('style="');
});
