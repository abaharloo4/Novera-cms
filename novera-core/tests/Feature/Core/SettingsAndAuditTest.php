<?php

declare(strict_types=1);

use App\Core\Actions\AuditLogger;
use App\Core\Actions\SettingsStore;
use App\Core\Models\AuditLog;
use App\Core\Models\Setting;

it('encrypts secret settings at rest and masks them in audit logs', function (): void {
    $audit = new AuditLogger;
    $store = new SettingsStore($audit);

    $store->set('plugin', 'api_secret', 'sk_live_top_secret_999', type: 'secret', scopeId: 'zarinpal', actorId: '1');

    $rawRow = Setting::query()->where('key', 'api_secret')->firstOrFail();
    expect($rawRow->is_encrypted)->toBeTrue();
    expect($rawRow->value)->not->toBe('sk_live_top_secret_999');
    expect($store->get('plugin', 'api_secret', scopeId: 'zarinpal'))->toBe('sk_live_top_secret_999');

    $log = AuditLog::query()->where('action', 'settings.updated')->firstOrFail();
    expect($log->after_json)->toContain('***');
    expect($log->after_json)->not->toContain('sk_live_top_secret_999');
});

it('enforces append-only immutability on audit logs', function (): void {
    $audit = new AuditLogger;
    $log = $audit->record('security.test', after: ['password' => 'plain123', 'ok' => true]);

    expect($log->after_json)->not->toContain('plain123');
    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});
