<?php

declare(strict_types=1);

namespace App\Cloud\Actions;

use App\Cloud\Crypto\AsymmetricSigner;
use App\Cloud\Models\CloudActivation;
use App\Cloud\Models\CloudLicense;
use App\Cloud\Models\CloudSigningKey;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Novera\LicenseGuard\LicenseGuard;
use RuntimeException;

final class LicenseIssuer
{
    public const int MAX_STAGING_ACTIVATIONS = 5;

    public function rotateSigningKey(?string $keyId = null): CloudSigningKey
    {
        $pair = AsymmetricSigner::generateKeyPair(AsymmetricSigner::ALGO_ED25519);
        CloudSigningKey::query()->where('is_active', true)->update(['is_active' => false]);

        $prefix = $pair['algorithm'] === AsymmetricSigner::ALGO_ED25519 ? 'ed25519_' : 'ecdsa_';

        return CloudSigningKey::query()->create([
            'key_id' => $keyId ?? $prefix.date('Ymd').'_'.Str::lower(Str::random(6)),
            'algorithm' => $pair['algorithm'],
            'public_key_pem' => $pair['public_key'],
            'private_key_encrypted' => Crypt::encryptString($pair['private_key']),
            'is_active' => true,
        ]);
    }

    /**
     * @param  list<string>  $entitlements
     * @return array{license: CloudLicense, raw_key: string}
     */
    public function issueLicense(
        string $customerEmail,
        array $entitlements,
        int $seatLimit = 1,
        ?Carbon $expiresAt = null,
    ): array {
        $rawKey = 'NVR-'.strtoupper(Str::random(6)).'-'.strtoupper(Str::random(6)).'-'.strtoupper(Str::random(6));

        $license = CloudLicense::query()->create([
            'license_key_hash' => hash('sha256', $rawKey),
            'license_key_prefix' => substr($rawKey, 0, 10),
            'customer_email' => strtolower(trim($customerEmail)),
            'entitlements_json' => array_values(array_unique($entitlements)),
            'seat_limit' => $seatLimit,
            'status' => 'active',
            'expires_at' => $expiresAt,
        ]);

        return ['license' => $license, 'raw_key' => $rawKey];
    }

    /**
     * @return array{key_id: string, raw_payload_json: string, signature_b64: string, domain: string, is_staging: bool, algorithm: string, expires_at: string, grace_until: string}
     */
    public function activate(string $rawKey, string $host, int $graceDays = 14, ?string $requiredProductId = null, bool $rejectExpired = false): array
    {
        $license = CloudLicense::query()
            ->where('license_key_hash', hash('sha256', trim($rawKey)))
            ->first();

        if ($license === null || $license->status !== 'active') {
            throw new RuntimeException('License key is invalid or revoked.');
        }

        if ($rejectExpired && $license->expires_at !== null && $license->expires_at->copy()->addDays($graceDays)->isPast()) {
            throw new RuntimeException('License key has expired.');
        }

        if ($requiredProductId !== null && $requiredProductId !== '' && ! in_array($requiredProductId, $license->entitlements_json, true)) {
            throw new RuntimeException("License key is not entitled to product [{$requiredProductId}].");
        }

        $domain = LicenseGuard::canonicalDomain($host);
        $isStaging = LicenseGuard::isStagingOrLocal($domain);

        $existing = CloudActivation::query()
            ->where('cloud_license_id', $license->id)
            ->where('domain', $domain)
            ->first();

        $needsSeat = $existing === null || $existing->status !== 'active';

        if ($needsSeat && $isStaging) {
            $activeStagingSeats = CloudActivation::query()
                ->where('cloud_license_id', $license->id)
                ->where('is_staging', true)
                ->where('status', 'active')
                ->count();

            if ($activeStagingSeats >= self::MAX_STAGING_ACTIVATIONS) {
                throw new RuntimeException('Staging domain activation limit reached.');
            }
        }

        if ($needsSeat && ! $isStaging) {
            $activePaidSeats = CloudActivation::query()
                ->where('cloud_license_id', $license->id)
                ->where('is_staging', false)
                ->where('status', 'active')
                ->count();

            if ($activePaidSeats >= $license->seat_limit) {
                throw new RuntimeException('License seat limit reached. Deactivate another domain first.');
            }
        }

        CloudActivation::query()->updateOrCreate(
            ['cloud_license_id' => $license->id, 'domain' => $domain],
            ['is_staging' => $isStaging, 'status' => 'active', 'last_seen_at' => Carbon::now('UTC')],
        );

        $signingKey = CloudSigningKey::query()->where('is_active', true)->firstOrFail();
        $now = Carbon::now('UTC');
        $expiresAt = $license->expires_at ?? $now->copy()->addYear();

        $payload = [
            'license_id' => $license->id,
            'domain' => $domain,
            'is_staging' => $isStaging,
            'entitlements' => $license->entitlements_json,
            'issued_at' => $now->timestamp,
            'expires_at' => $expiresAt->timestamp,
            'grace_until' => $expiresAt->copy()->addDays($graceDays)->timestamp,
            'key_id' => $signingKey->key_id,
        ];

        $signed = AsymmetricSigner::signPayload(
            $payload,
            Crypt::decryptString($signingKey->private_key_encrypted),
            $signingKey->algorithm,
        );

        return [
            'key_id' => $signingKey->key_id,
            'raw_payload_json' => $signed['raw_payload_json'],
            'signature_b64' => $signed['signature_b64'],
            'domain' => $domain,
            'is_staging' => $isStaging,
            'algorithm' => $signed['algorithm'],
            'expires_at' => $expiresAt->toIso8601String(),
            'grace_until' => $expiresAt->copy()->addDays($graceDays)->toIso8601String(),
        ];
    }

    public function deactivate(string $rawKey, string $host): void
    {
        $license = CloudLicense::query()
            ->where('license_key_hash', hash('sha256', trim($rawKey)))
            ->first();

        if ($license === null || $license->status !== 'active') {
            throw new RuntimeException('License key is invalid or revoked.');
        }

        CloudActivation::query()
            ->where('cloud_license_id', $license->id)
            ->where('domain', LicenseGuard::canonicalDomain($host))
            ->update(['status' => 'deactivated']);
    }

    public function revoke(CloudLicense $license): void
    {
        $license->update(['status' => 'revoked']);
    }
}
