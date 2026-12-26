<?php

declare(strict_types=1);

use App\Api\Actions\WebhookManager;
use App\Api\Domain\ProblemDetails;
use App\Api\Domain\SsrfGuard;
use App\Api\Domain\WebhookSigner;
use App\Core\Actions\AuditLogger;
use App\Core\Actions\OutboxPublisher;
use App\Core\Actions\SettingsStore;
use App\Ops\Actions\EmergencyMode;
use App\Ops\Actions\HealthChecker;
use App\Ops\Actions\InstallerGuard;
use App\Ops\Actions\RequirementsChecker;

it('blocks SSRF targets on outbound webhook URLs and allows HTTPS public URLs', function (): void {
    expect(fn () => SsrfGuard::assertSafeUrl('http://127.0.0.1/hook'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://127.0.0.1/hook'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://169.254.169.254/latest/meta-data'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://10.0.0.1/internal'))->toThrow(InvalidArgumentException::class);
    expect(fn () => SsrfGuard::assertSafeUrl('https://localhost/admin'))->toThrow(InvalidArgumentException::class);

    $manager = new WebhookManager(new OutboxPublisher);
    $endpoint = $manager->register('https://1.1.1.1/webhook', ['content.entry.published'], 'whsec_test_123');
    $queued = $manager->queueEvent('content.entry.published', ['entry_id' => 99]);

    expect($endpoint->is_active)->toBeTrue();
    expect($queued)->toBe(1);
});

it('signs and verifies webhook payloads with replay protection and emits RFC 7807 errors', function (): void {
    $now = 1_700_000_000;
    $sig = WebhookSigner::sign('{"id":1}', 'secret', $now);

    expect(WebhookSigner::verify('{"id":1}', 'secret', $now, $sig, now: $now + 60))->toBeTrue();
    expect(WebhookSigner::verify('{"id":1}', 'secret', $now, $sig, now: $now + 600))->toBeFalse();
    expect(WebhookSigner::verify('{"id":2}', 'secret', $now, $sig, now: $now))->toBeFalse();

    $response = ProblemDetails::response('forbidden', 'Access Denied', 403, 'Missing permission');
    expect($response->getStatusCode())->toBe(403);
    expect($response->headers->get('Content-Type'))->toBe('application/problem+json');
});

it('supports permanent installer locking, health checks, and one-click emergency mode', function (): void {
    $installer = new InstallerGuard;
    $health = new HealthChecker($installer);

    expect($installer->isLocked())->toBeFalse();
    $installer->lock('0.1.0');
    expect($installer->isLocked())->toBeTrue();
    expect(fn () => $installer->lock('0.1.0'))->toThrow(RuntimeException::class);

    $report = $health->run();
    expect($report['status'])->toBe('healthy');
    expect($report['checks']['database'])->toBeTrue();
    expect($report['checks']['installer_locked'])->toBeTrue();

    $audit = new AuditLogger;
    $emergency = new EmergencyMode(new SettingsStore($audit), $audit);
    $emergency->activate('1', 'Suspected key leak');
    expect($emergency->isActive())->toBeTrue();

    $emergency->deactivate('1');
    expect($emergency->isActive())->toBeFalse();
});

it('requires PHP 8.3.0 in InstallerGuard and RequirementsChecker', function (): void {
    $installer = new InstallerGuard;
    $requirements = new RequirementsChecker;

    expect(RequirementsChecker::MIN_PHP_VERSION)->toBe('8.3.0');
    expect($requirements->check('8.2.9')['php_ok'])->toBeFalse();
    expect($requirements->check('8.3.0')['php_ok'])->toBeTrue();
    expect($installer->checkEnvironment('8.2.9')['ok'])->toBeFalse();
});
