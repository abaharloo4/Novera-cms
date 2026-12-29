<?php

declare(strict_types=1);

use App\PageBuilder\Actions\EditLockService;
use App\PageBuilder\Actions\PrivatePreviewTokenService;
use App\PageBuilder\Domain\PublishQualityChecker;

it('detects missing alt text, skipped heading levels, and empty links in PublishQualityChecker', function (): void {
    $checker = new PublishQualityChecker;

    $report = $checker->check([
        'schema_version' => 2,
        'sections' => [[
            'id' => 's1',
            'type' => 'section',
            'children' => [
                ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'تیتر یک', 'level' => 1]],
                ['id' => 'h3', 'type' => 'heading', 'settings' => ['text' => 'تیتر سه', 'level' => 3]],
                ['id' => 'img1', 'type' => 'image', 'settings' => ['src' => 'https://novera.ir/a.jpg', 'alt' => '']],
                ['id' => 'btn1', 'type' => 'button', 'settings' => ['label' => 'کلیک', 'url' => '#']],
            ],
        ]],
    ]);

    $codes = array_column($report['warnings'], 'code');
    expect($codes)->toContain('heading_skip');
    expect($codes)->toContain('missing_alt');
    expect($codes)->toContain('empty_link');
    expect($report['errors'])->toBe([]);
});

it('manages concurrent edit locks with heartbeat, conflict detection, release, and force takeover', function (): void {
    $locks = new EditLockService;

    $first = $locks->acquire(documentId: 10, userId: 1, userName: 'امیر');
    expect($first['acquired'])->toBeTrue();

    $blocked = $locks->acquire(documentId: 10, userId: 2, userName: 'سارا');
    expect($blocked['acquired'])->toBeFalse();
    expect($blocked['holder']['user_name'])->toBe('امیر');

    $refreshed = $locks->heartbeat(documentId: 10, userId: 1, userName: 'امیر');
    expect($refreshed['acquired'])->toBeTrue();

    $taken = $locks->takeOver(documentId: 10, userId: 2, userName: 'سارا');
    expect($taken['acquired'])->toBeTrue();
    expect($taken['holder']['user_id'])->toBe(2);

    $locks->release(documentId: 10, userId: 2);
    expect($locks->currentHolder(10))->toBeNull();
});

it('generates and verifies expiring signed private preview tokens', function (): void {
    $service = new PrivatePreviewTokenService('test-secret-key-123');

    $token = $service->generate(documentId: 42, ttlSeconds: 300);
    expect($service->verify(documentId: 42, token: $token))->toBeTrue();
    expect($service->verify(documentId: 99, token: $token))->toBeFalse();
    expect($service->verify(documentId: 42, token: 'tampered.token'))->toBeFalse();

    $expired = $service->generate(documentId: 42, ttlSeconds: -10);
    expect($service->verify(documentId: 42, token: $expired))->toBeFalse();
});
