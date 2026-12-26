<?php

declare(strict_types=1);

namespace Novera\LicenseGuard;

/**
 * Private verification SDK compiled inside every ionCube-encoded commercial plugin.
 * Never trusts booleans from open-source Novera Core — verifies the raw asymmetric
 * signature directly against its own encoded public key map.
 *
 * Supported algorithms:
 *   - ed25519   : sodium_crypto_sign_verify_detached (primary, per Spec-003)
 *   - ecdsa-p256: openssl_verify with OPENSSL_ALGO_SHA256 (legacy grace period)
 *
 * Each entry in $publicKeysById is:
 *   ['key' => '<public key material>', 'algo' => 'ed25519'|'ecdsa-p256-sha256']
 */
final class LicenseGuard
{
    /**
     * @param  array<string, array{key: string, algo: string}>  $publicKeysById  Map of key_id => ['key' => ..., 'algo' => ...]
     */
    public function __construct(
        private readonly array $publicKeysById,
    ) {}

    public function verify(
        string $rawPayloadJson,
        string $signatureBase64,
        string $keyId,
        string $requiredProductId,
        string $currentHost,
        ?int $nowTimestamp = null,
    ): LicenseStatus {
        $entry = $this->publicKeysById[$keyId] ?? null;
        if ($entry === null) {
            return LicenseStatus::InvalidTampered;
        }

        $publicKey = $entry['key'];
        $algorithm = $entry['algo'] !== '' ? $entry['algo'] : self::detectAlgorithmFromKeyId($keyId);

        $rawSignature = base64_decode($signatureBase64, true);
        if ($rawSignature === false) {
            return LicenseStatus::InvalidTampered;
        }

        $verified = self::verifySignature($rawPayloadJson, $rawSignature, $publicKey, $algorithm);
        if (! $verified) {
            return LicenseStatus::InvalidTampered;
        }

        $decoded = json_decode($rawPayloadJson, true);
        if (! is_array($decoded)) {
            return LicenseStatus::InvalidTampered;
        }

        $entitlements = $decoded['entitlements'] ?? null;
        if (! is_array($entitlements) || ! in_array($requiredProductId, $entitlements, true)) {
            return LicenseStatus::InvalidTampered;
        }

        $boundDomain = is_string($decoded['domain'] ?? null) ? self::canonicalDomain($decoded['domain']) : '';
        $actualDomain = self::canonicalDomain($currentHost);

        if (! self::isStagingOrLocal($actualDomain) && $boundDomain !== $actualDomain) {
            return LicenseStatus::InvalidTampered;
        }

        $now = $nowTimestamp ?? time();
        $expiresAt = is_int($decoded['expires_at'] ?? null) ? $decoded['expires_at'] : null;
        $graceUntil = is_int($decoded['grace_until'] ?? null) ? $decoded['grace_until'] : null;

        if ($expiresAt !== null && $now > $expiresAt) {
            if ($graceUntil !== null && $now <= $graceUntil) {
                return LicenseStatus::GracePeriod;
            }

            return LicenseStatus::ExpiredReadonly;
        }

        return LicenseStatus::Valid;
    }

    private static function verifySignature(string $payload, string $signature, string $publicKey, string $algorithm): bool
    {
        if ($algorithm === 'ed25519') {
            if (! function_exists('sodium_crypto_sign_verify_detached')) {
                return false;
            }

            $publicKeyRaw = base64_decode($publicKey, true);
            if ($publicKeyRaw === false || strlen($publicKeyRaw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return false;
            }

            return sodium_crypto_sign_verify_detached($signature, $payload, $publicKeyRaw) === true;
        }

        // Legacy ECDSA P-256 / SHA-256
        return openssl_verify($payload, $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    private static function detectAlgorithmFromKeyId(string $keyId): string
    {
        return str_starts_with($keyId, 'ed25519_') ? 'ed25519' : 'ecdsa-p256-sha256';
    }

    public static function canonicalDomain(string $host): string
    {
        $clean = strtolower(trim($host));
        $clean = (string) preg_replace('#^https?://#', '', $clean);
        $clean = explode('/', $clean)[0];
        $clean = explode(':', $clean)[0];

        return str_starts_with($clean, 'www.') ? substr($clean, 4) : $clean;
    }

    public static function isStagingOrLocal(string $domain): bool
    {
        return $domain === 'localhost'
            || $domain === '127.0.0.1'
            || str_ends_with($domain, '.local')
            || str_ends_with($domain, '.test')
            || str_starts_with($domain, 'staging.')
            || str_starts_with($domain, 'dev.');
    }
}
