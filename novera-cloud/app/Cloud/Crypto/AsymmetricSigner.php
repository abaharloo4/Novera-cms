<?php

declare(strict_types=1);

namespace App\Cloud\Crypto;

use RuntimeException;

/**
 * Asymmetric signer for Novera Cloud license tokens.
 *
 * Primary algorithm: Ed25519 (per Spec-003 FR-CLD-02 and constitution principle 3).
 * Legacy algorithm: ECDSA P-256 / SHA-256 (retained for `key_id` rotation grace period).
 *
 * Key IDs encode the algorithm prefix: `ed25519_*` or `ecdsa_*`.
 */
final class AsymmetricSigner
{
    public const ALGO_ED25519 = 'ed25519';

    public const ALGO_ECDSA_P256 = 'ecdsa-p256-sha256';

    /**
     * Detect whether ext-sodium is available (required for Ed25519).
     */
    public static function sodiumAvailable(): bool
    {
        return function_exists('sodium_crypto_sign_keypair')
            && function_exists('sodium_crypto_sign')
            && function_exists('sodium_crypto_sign_verify_detached');
    }

    /**
     * Generate a new keypair.
     *
     * @param  string  $algorithm  One of ALGO_ED25519 or ALGO_ECDSA_P256
     * @return array{public_key: string, private_key: string, algorithm: string}
     */
    public static function generateKeyPair(string $algorithm = self::ALGO_ED25519): array
    {
        if ($algorithm === self::ALGO_ED25519) {
            if (self::sodiumAvailable()) {
                $keyPair = sodium_crypto_sign_keypair();
                $publicKey = sodium_crypto_sign_publickey($keyPair);
                $secretKey = sodium_crypto_sign_secretkey($keyPair);

                return [
                    'public_key' => base64_encode($publicKey),
                    'private_key' => base64_encode($secretKey),
                    'algorithm' => self::ALGO_ED25519,
                ];
            }

            // Sodium unavailable: fall back to ECDSA with a distinct key_id prefix.
            error_log('Novera Cloud: ext-sodium not available; falling back to ECDSA P-256');

            return self::generateKeyPairEcdsa();
        }

        return self::generateKeyPairEcdsa();
    }

    /**
     * @return array{public_key: string, private_key: string, algorithm: string}
     */
    private static function generateKeyPairEcdsa(): array
    {
        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];

        $configPath = self::detectOpensslConfig();
        if ($configPath !== null) {
            $options['config'] = $configPath;
        }

        $resource = openssl_pkey_new($options);

        if ($resource === false) {
            throw new RuntimeException('Failed to generate ECDSA P-256 key pair via OpenSSL: '.(openssl_error_string() ?: 'unknown error'));
        }

        $privatePem = '';
        if (! openssl_pkey_export($resource, $privatePem, null, $options)) {
            throw new RuntimeException('Failed to export private key.');
        }

        $details = openssl_pkey_get_details($resource);
        if (! is_array($details) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Failed to extract public key.');
        }

        return [
            'public_key' => $details['key'],
            'private_key' => $privatePem,
            'algorithm' => self::ALGO_ECDSA_P256,
        ];
    }

    /**
     * Sign a canonical payload.
     *
     * @param  array<string, mixed>  $payload
     * @param  string  $privateKey  Base64-encoded raw key (Ed25519) or PEM (ECDSA)
     * @return array{raw_payload_json: string, signature_b64: string, algorithm: string}
     */
    public static function signPayload(array $payload, string $privateKey, string $algorithm): array
    {
        $canonical = self::canonicalJson($payload);

        if ($algorithm === self::ALGO_ED25519) {
            if (! self::sodiumAvailable()) {
                throw new RuntimeException('ext-sodium is required for Ed25519 signing.');
            }

            $secretKey = base64_decode($privateKey, true);
            if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
                throw new RuntimeException('Invalid Ed25519 secret key.');
            }

            $signature = sodium_crypto_sign_detached($canonical, $secretKey);

            return [
                'raw_payload_json' => $canonical,
                'signature_b64' => base64_encode($signature),
                'algorithm' => self::ALGO_ED25519,
            ];
        }

        $signature = '';
        if (! openssl_sign($canonical, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign license payload.');
        }

        return [
            'raw_payload_json' => $canonical,
            'signature_b64' => base64_encode($signature),
            'algorithm' => self::ALGO_ECDSA_P256,
        ];
    }

    /**
     * Verify a signature against a public key.
     *
     * @param  string  $publicKey  Base64-encoded raw key (Ed25519) or PEM (ECDSA)
     */
    public static function verifySignature(string $rawPayloadJson, string $signatureB64, string $publicKey, string $algorithm): bool
    {
        if ($algorithm === self::ALGO_ED25519) {
            if (! self::sodiumAvailable()) {
                return false;
            }

            $publicKeyRaw = base64_decode($publicKey, true);
            if ($publicKeyRaw === false || strlen($publicKeyRaw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return false;
            }

            $signature = base64_decode($signatureB64, true);
            if ($signature === false) {
                return false;
            }

            return sodium_crypto_sign_verify_detached($signature, $rawPayloadJson, $publicKeyRaw) === true;
        }

        $rawSig = base64_decode($signatureB64, true);
        if ($rawSig === false) {
            return false;
        }

        return openssl_verify($rawPayloadJson, $rawSig, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * Detect algorithm prefix from a key ID.
     */
    public static function algorithmFromKeyId(string $keyId): string
    {
        if (str_starts_with($keyId, 'ed25519_')) {
            return self::ALGO_ED25519;
        }

        return self::ALGO_ECDSA_P256;
    }

    /**
     * @param  array<int|string, mixed>  $data
     */
    public static function canonicalJson(array $data): string
    {
        $sorted = self::recursiveKeySort($data);

        return json_encode($sorted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function detectOpensslConfig(): ?string
    {
        $envPath = getenv('OPENSSL_CONF');
        if (is_string($envPath) && $envPath !== '' && is_file($envPath)) {
            return $envPath;
        }

        $candidates = [
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'openssl.cnf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    private static function recursiveKeySort(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::recursiveKeySort($value);
            }
        }

        return $data;
    }
}
