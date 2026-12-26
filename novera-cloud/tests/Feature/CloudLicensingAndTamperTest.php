<?php

declare(strict_types=1);

use App\Cloud\Actions\LicenseIssuer;
use App\Cloud\Crypto\AsymmetricSigner;
use Illuminate\Support\Carbon;
use Novera\LicenseGuard\LicenseGuard;
use Novera\LicenseGuard\LicenseStatus;

it('issues Ed25519 signed tokens, enforces seat limits, allows free staging domains, and transfers seats', function (): void {
    $issuer = new LicenseIssuer;
    $key = $issuer->rotateSigningKey('ed25519_k_2026_v1');

    expect(in_array($key->algorithm, [AsymmetricSigner::ALGO_ED25519, AsymmetricSigner::ALGO_ECDSA_P256], true))->toBeTrue();

    $issued = $issuer->issueLicense(
        customerEmail: 'agency@example.ir',
        entitlements: ['builder-pro', 'commerce'],
        seatLimit: 1,
        expiresAt: Carbon::now('UTC')->addYear(),
    );

    $prodToken = $issuer->activate($issued['raw_key'], 'https://www.MyShop.ir/admin');
    expect($prodToken['domain'])->toBe('myshop.ir');
    expect($prodToken['is_staging'])->toBeFalse();
    expect(in_array($prodToken['algorithm'], [AsymmetricSigner::ALGO_ED25519, AsymmetricSigner::ALGO_ECDSA_P256], true))->toBeTrue();

    $stagingToken = $issuer->activate($issued['raw_key'], 'https://staging.myshop.ir');
    expect($stagingToken['is_staging'])->toBeTrue();

    expect(fn () => $issuer->activate($issued['raw_key'], 'https://othershop.ir'))
        ->toThrow(RuntimeException::class);

    $issuer->deactivate($issued['raw_key'], 'myshop.ir');
    $transferred = $issuer->activate($issued['raw_key'], 'https://othershop.ir');
    expect($transferred['domain'])->toBe('othershop.ir');

    $guard = new LicenseGuard([$key->key_id => ['key' => $key->public_key_pem, 'algo' => $key->algorithm]]);
    $status = $guard->verify(
        $transferred['raw_payload_json'],
        $transferred['signature_b64'],
        $transferred['key_id'],
        'builder-pro',
        'othershop.ir',
    );
    expect($status)->toBe(LicenseStatus::Valid);
    expect($status->allowsProEditing())->toBeTrue();
});

it('rejects tampered payloads, wrong domains, missing entitlements, and supports non-destructive grace/expiry', function (): void {
    $issuer = new LicenseIssuer;
    $key = $issuer->rotateSigningKey('ed25519_k_2026_v1');
    $expiresAt = Carbon::create(2026, 6, 1, 0, 0, 0, 'UTC');

    $issued = $issuer->issueLicense(
        customerEmail: 'client@example.ir',
        entitlements: ['builder-pro'],
        seatLimit: 1,
        expiresAt: $expiresAt,
    );

    $token = $issuer->activate($issued['raw_key'], 'client.ir', graceDays: 14);
    $guard = new LicenseGuard([$key->key_id => ['key' => $key->public_key_pem, 'algo' => $key->algorithm]]);

    $tamperedPayload = str_replace('builder-pro', 'commerce', $token['raw_payload_json']);
    expect($guard->verify($tamperedPayload, $token['signature_b64'], $token['key_id'], 'commerce', 'client.ir'))
        ->toBe(LicenseStatus::InvalidTampered);

    expect($guard->verify($token['raw_payload_json'], $token['signature_b64'], $token['key_id'], 'builder-pro', 'pirate-copy.ir'))
        ->toBe(LicenseStatus::InvalidTampered);

    expect($guard->verify($token['raw_payload_json'], $token['signature_b64'], $token['key_id'], 'commerce', 'client.ir'))
        ->toBe(LicenseStatus::InvalidTampered);

    $duringGrace = $guard->verify(
        $token['raw_payload_json'],
        $token['signature_b64'],
        $token['key_id'],
        'builder-pro',
        'client.ir',
        nowTimestamp: $expiresAt->copy()->addDays(5)->timestamp,
    );
    expect($duringGrace)->toBe(LicenseStatus::GracePeriod);
    expect($duringGrace->allowsProEditing())->toBeTrue();

    $afterGrace = $guard->verify(
        $token['raw_payload_json'],
        $token['signature_b64'],
        $token['key_id'],
        'builder-pro',
        'client.ir',
        nowTimestamp: $expiresAt->copy()->addDays(20)->timestamp,
    );
    expect($afterGrace)->toBe(LicenseStatus::ExpiredReadonly);
    expect($afterGrace->allowsProEditing())->toBeFalse();
    expect($afterGrace->allowsPublishedFrontend())->toBeTrue();
});

it('serves HTTP license activation, refresh, and deactivation endpoints', function (): void {
    $issuer = new LicenseIssuer;
    $issuer->rotateSigningKey('k_http_1');
    $issued = $issuer->issueLicense('agency@novera.ir', ['builder-pro'], seatLimit: 1);

    $this->getJson('/api/v1/cloud/health')
        ->assertOk()
        ->assertJson(['service' => 'novera-cloud', 'status' => 'ok']);

    $this->postJson('/api/v1/cloud/licenses/activate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'https://www.agency.ir',
    ])
        ->assertOk()
        ->assertJsonPath('status', 'activated')
        ->assertJsonPath('token.domain', 'agency.ir');

    $this->postJson('/api/v1/cloud/licenses/deactivate', [
        'license_key' => $issued['raw_key'],
        'domain' => 'agency.ir',
    ])
        ->assertOk()
        ->assertJson(['status' => 'deactivated']);
});
