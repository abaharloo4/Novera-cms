<?php

declare(strict_types=1);

use App\Api\ProblemDetails;
use App\Api\WebhookSignatureService;
use App\Core\Actions\EmergencyModeService;

it('builds RFC 7807 compliant API error payloads (Phase 20)', function (): void {
    $error = ProblemDetails::make(
        status: 422,
        code: 'validation_failed',
        title: 'اطلاعات ارسالی نامعتبر است.',
        detail: 'فیلد موبایل الزامی است.',
    );

    expect($error)->toMatchArray([
        'type' => 'https://novera.ir/errors/validation_failed',
        'title' => 'اطلاعات ارسالی نامعتبر است.',
        'status' => 422,
        'detail' => 'فیلد موبایل الزامی است.',
        'code' => 'validation_failed',
    ]);
});

it('signs and verifies HMAC-SHA256 webhooks with replay protection (Phase 21)', function (): void {
    $signer = new WebhookSignatureService;
    $now = 1_700_000_000;
    $payload = '{"event":"order.paid","id":"ORD-1"}';
    $secret = 'whsec_test_secret';

    $sig = $signer->sign($payload, $secret, $now);
    expect($signer->verify($payload, $secret, $now, $sig, now: $now + 60))->toBeTrue();
    expect($signer->verify($payload, $secret, $now, $sig, now: $now + 600))->toBeFalse();
    expect($signer->verify('{"tampered":true}', $secret, $now, $sig, now: $now))->toBeFalse();
});

it('toggles one-click emergency mode disabling payments, plugins, API, and registration (Phase 22)', function (): void {
    $emergency = new EmergencyModeService;

    expect($emergency->isActive())->toBeFalse();
    $emergency->activate('security-incident', actorId: '1');
    expect($emergency->isActive())->toBeTrue();
    expect($emergency->flags())->toBe([
        'payments_disabled' => true,
        'plugins_disabled' => true,
        'api_disabled' => true,
        'registration_disabled' => true,
    ]);

    $emergency->deactivate();
    expect($emergency->isActive())->toBeFalse();
});
