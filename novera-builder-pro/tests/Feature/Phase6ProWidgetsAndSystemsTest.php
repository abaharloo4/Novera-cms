<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Forms\FormSubmissionService;
use Novera\BuilderPro\Popups\PopupService;
use Novera\BuilderPro\ProExtraWidgets;
use Novera\BuilderPro\ProPluginHooks;

it('registers all 27 new priority A/B Pro widgets with structured controls and elementorType', function (): void {
    $specs = ProExtraWidgets::specs();
    expect(count($specs))->toBe(27);

    foreach ($specs as $spec) {
        expect($spec['type'])->toStartWith('pro.');
        expect($spec['elementorType'])->not->toBe('');
        expect($spec['controls'])->toBeArray();
    }
});

it('renders new Pro widgets safely with recursion/cycle guards and microdata', function (): void {
    $hooks = new ProPluginHooks(new DisplayConditionEvaluator, new BindingResolver);

    $breadcrumbs = $hooks->renderDynamicSlot('', 'b1', ['type' => 'pro.breadcrumbs', 'settings' => ['home_label' => 'خانه']], []);
    expect($breadcrumbs)->toContain('BreadcrumbList');

    $search = $hooks->renderDynamicSlot('', 's1', ['type' => 'pro.search', 'settings' => ['placeholder' => '<script>x</script>']], []);
    expect($search)->not->toContain('<script>');

    $postContentGuarded = $hooks->renderDynamicSlot('', 'pc1', ['type' => 'pro.post_content', 'settings' => []], ['rendering_post_content' => true]);
    expect($postContentGuarded)->toContain('data-recursion-blocked="true"');

    $templateCycle = $hooks->renderDynamicSlot('', 't1', ['type' => 'pro.template', 'settings' => ['template_id' => 'tpl-1']], ['template_stack' => ['tpl-1']]);
    expect($templateCycle)->toContain('data-cycle-blocked="true"');

    $login = $hooks->renderDynamicSlot('', 'l1', ['type' => 'pro.login', 'settings' => ['action' => 'javascript:alert(1)']], []);
    expect($login)->toContain('action="#"');
});

it('validates Iranian mobile, national ID checksum, number, and acceptance fields', function (): void {
    $service = new FormSubmissionService;
    $fields = [
        ['name' => 'mobile', 'type' => 'iran_mobile', 'required' => true],
        ['name' => 'nid', 'type' => 'national_id', 'required' => true],
        ['name' => 'age', 'type' => 'number', 'required' => true],
        ['name' => 'terms', 'type' => 'acceptance', 'required' => true],
    ];

    $valid = $service->validate($fields, [
        'mobile' => '09123456789',
        'nid' => '0013520849',
        'age' => '28',
        'terms' => '1',
    ]);
    expect($valid['valid'])->toBeTrue();

    $invalid = $service->validate($fields, [
        'mobile' => '08123456789',
        'nid' => '1111111111',
        'age' => 'abc',
        'terms' => '0',
    ]);
    expect($invalid['valid'])->toBeFalse();
    expect($invalid['errors'])->toHaveKeys(['mobile', 'nid', 'age', 'terms']);
});

it('renders accessible popup markup with close button, focus trap, and scroll-to-element trigger', function (): void {
    $service = new PopupService(new DisplayConditionEvaluator);

    $html = $service->renderMarkup([
        'id' => 'promo-1',
        'title' => 'پیشنهاد ویژه',
        'position' => 'bottom',
        'trigger' => ['type' => 'on_scroll_to_element', 'value' => '#pricing'],
        'html' => '<p>تخفیف</p>',
    ]);

    expect($html)->toContain('data-trigger-type="on_scroll_to_element"');
    expect($html)->toContain('data-focus-trap="true"');
    expect($html)->toContain('data-close-on-esc="true"');
    expect($html)->toContain('data-position="bottom"');
    expect($html)->toContain('class="nb-popup-close"');
});
