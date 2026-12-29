<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Forms\FormSubmissionService;
use Novera\BuilderPro\Popups\PopupService;

it('validates form submissions, blocks honeypot bots, and neutralizes CSV formula injection', function (): void {
    $service = new FormSubmissionService;

    $fields = [
        ['name' => 'full_name', 'type' => 'text', 'required' => true],
        ['name' => 'email', 'type' => 'email', 'required' => true],
        ['name' => 'phone', 'type' => 'tel', 'required' => false],
    ];

    $badEmail = $service->validate($fields, ['full_name' => 'علی', 'email' => 'not-an-email']);
    expect($badEmail['valid'])->toBeFalse();
    expect($badEmail['errors'])->toHaveKey('email');

    $honeypot = $service->validate($fields, [
        'full_name' => 'ربات',
        'email' => 'bot@example.com',
        '_nv_hp' => 'spam-filled',
    ]);
    expect($honeypot['valid'])->toBeFalse();
    expect($honeypot['is_spam'])->toBeTrue();

    $good = $service->validate($fields, [
        'full_name' => '=SUM(A1:A2)',
        'email' => 'ali@example.com',
        'phone' => '09121234567',
    ]);
    expect($good['valid'])->toBeTrue();
    expect($good['is_spam'])->toBeFalse();

    $csv = $service->exportCsv(
        ['full_name', 'email'],
        [$good['data']],
    );
    expect($csv)->toContain("'=SUM(A1:A2)");
    expect($csv)->toContain('ali@example.com');
});

it('evaluates popup triggers, display conditions, frequency caps, and renders accessible markup', function (): void {
    $service = new PopupService(new DisplayConditionEvaluator);

    $popup = [
        'id' => 'promo_nowruz',
        'title' => 'پیشنهاد ویژه',
        'html' => '<p>۲۰٪ تخفیف</p>',
        'trigger' => ['type' => 'on_scroll', 'value' => 40],
        'frequency' => ['max_shows' => 2, 'cooldown_hours' => 24],
        'conditions' => ['type' => 'locale', 'value' => 'fa'],
    ];

    expect($service->shouldEmit($popup, ['locale' => 'fa'], shownCount: 0))->toBeTrue();
    expect($service->shouldEmit($popup, ['locale' => 'en'], shownCount: 0))->toBeFalse();
    expect($service->shouldEmit($popup, ['locale' => 'fa'], shownCount: 2))->toBeFalse();

    $markup = $service->renderMarkup($popup);
    expect($markup)->toContain('role="dialog"');
    expect($markup)->toContain('aria-modal="true"');
    expect($markup)->toContain('data-nv-popup="promo_nowruz"');
    expect($markup)->toContain('data-trigger-type="on_scroll"');
    expect($markup)->toContain('data-trigger-value="40"');
});
