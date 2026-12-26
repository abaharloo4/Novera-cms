<?php

declare(strict_types=1);

use Novera\BuilderPro\Conditions\DisplayConditionEvaluator;
use Novera\BuilderPro\Dynamic\BindingResolver;
use Novera\BuilderPro\Governance\ClientSafeGuard;
use Novera\BuilderPro\License\ProLicenseEnforcer;
use Novera\BuilderPro\ThemeBuilder\TemplateAssignmentResolver;
use Novera\LicenseGuard\LicenseGuard;
use Novera\LicenseGuard\LicenseStatus;

it('enforces independent asymmetric license verification inside Builder Pro', function (): void {
    $opensslOpts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
    $cnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
    if (is_file($cnf)) {
        $opensslOpts['config'] = $cnf;
    }

    $res = openssl_pkey_new($opensslOpts);
    expect($res)->not->toBeFalse();
    $priv = '';
    openssl_pkey_export($res, $priv, null, $opensslOpts);
    $details = openssl_pkey_get_details($res);
    $pub = $details['key'];

    $payload = json_encode([
        'domain' => 'agency.ir',
        'entitlements' => ['builder-pro'],
        'expires_at' => time() + 86400,
        'grace_until' => time() + 86400 * 14,
        'key_id' => 'k1',
    ], JSON_THROW_ON_ERROR);

    $sig = '';
    openssl_sign($payload, $sig, $priv, OPENSSL_ALGO_SHA256);
    $sigB64 = base64_encode($sig);

    $enforcer = new ProLicenseEnforcer(new LicenseGuard(['k1' => ['key' => $pub, 'algo' => 'ecdsa-p256-sha256']]));

    expect($enforcer->evaluate($payload, $sigB64, 'k1', 'agency.ir'))->toBe(LicenseStatus::Valid);
    $enforcer->assertCanEditPro($payload, $sigB64, 'k1', 'agency.ir');

    expect(fn () => $enforcer->assertCanEditPro($payload, $sigB64, 'k1', 'stolen-domain.ir'))
        ->toThrow(RuntimeException::class);
});

it('resolves whitelisted dynamic bindings with strict HTML and URL escaping', function (): void {
    $resolver = new BindingResolver;
    $resolver->registerPath('entry.title', static fn (array $ctx): mixed => $ctx['entry']['title'] ?? null);
    $resolver->registerPath('entry.link', static fn (array $ctx): mixed => $ctx['entry']['link'] ?? null);

    $safeTitle = $resolver->resolve(
        ['$bind' => 'entry.title', 'prefix' => 'پروژه: ', 'fallback' => 'بدون عنوان'],
        ['entry' => ['title' => '<script>alert(1)</script>نوورا']],
    );

    expect($safeTitle)->not->toContain('<script>');
    expect($safeTitle)->toContain('نوورا');

    $safeUrl = $resolver->resolve(
        ['$bind' => 'entry.link'],
        ['entry' => ['link' => 'javascript:alert(1)']],
        escapeContext: 'url',
    );
    expect($safeUrl)->toBe('#');
});

it('evaluates nested server-side display conditions accurately', function (): void {
    $evaluator = new DisplayConditionEvaluator;

    $conditions = [
        'all' => [
            ['type' => 'authenticated', 'value' => true],
            [
                'any' => [
                    ['type' => 'role', 'value' => 'vip'],
                    ['type' => 'utm_source', 'value' => 'nowruz'],
                ],
            ],
        ],
    ];

    expect($evaluator->shouldRender($conditions, ['authenticated' => true, 'roles' => ['vip']]))->toBeTrue();
    expect($evaluator->shouldRender($conditions, ['authenticated' => true, 'roles' => ['guest']]))->toBeFalse();
    expect($evaluator->shouldRender($conditions, ['authenticated' => false, 'roles' => ['vip']]))->toBeFalse();
});

it('resolves Theme Builder template priority and detects equal-priority conflicts', function (): void {
    $resolver = new TemplateAssignmentResolver;

    $templates = [
        ['id' => 'tpl_all_single', 'template_type' => 'single', 'priority' => 10, 'rules' => []],
        ['id' => 'tpl_portfolio', 'template_type' => 'single', 'priority' => 50, 'rules' => ['post_type' => 'portfolio']],
    ];

    $result = $resolver->resolve($templates, 'single', ['post_type' => 'portfolio']);
    expect($result)->toBe(['template_id' => 'tpl_portfolio', 'has_conflict' => false]);

    $templates[] = ['id' => 'tpl_portfolio_dup', 'template_type' => 'single', 'priority' => 50, 'rules' => ['post_type' => 'portfolio']];
    $conflict = $resolver->resolve($templates, 'single', ['post_type' => 'portfolio']);
    expect($conflict['has_conflict'])->toBeTrue();
});

it('enforces Client-Safe Mode and Locked Regions server-side', function (): void {
    $guard = new ClientSafeGuard;

    $base = [
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'settings' => [],
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'قدیمی', 'level' => 1], 'children' => []],
                ['id' => 'locked_cta', 'type' => 'button', 'locked' => true, 'settings' => ['label' => 'ثابت'], 'children' => []],
            ],
        ]],
    ];

    $allowedEdit = $base;
    $allowedEdit['sections'][0]['children'][0]['settings']['text'] = 'متن جدید مشتری';
    $guard->assertClientSafeMutation($base, $allowedEdit);

    $illegalLockedEdit = $base;
    $illegalLockedEdit['sections'][0]['children'][1]['settings']['label'] = 'تغییر قفل‌شده';
    expect(fn () => $guard->assertClientSafeMutation($base, $illegalLockedEdit))
        ->toThrow(RuntimeException::class);

    $illegalDelete = $base;
    unset($illegalDelete['sections'][0]['children'][1]);
    $illegalDelete['sections'][0]['children'] = array_values($illegalDelete['sections'][0]['children']);
    expect(fn () => $guard->assertClientSafeMutation($base, $illegalDelete))
        ->toThrow(RuntimeException::class);
});
