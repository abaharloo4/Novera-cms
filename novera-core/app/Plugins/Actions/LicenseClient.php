<?php

declare(strict_types=1);

namespace App\Plugins\Actions;

use App\Core\Actions\SettingsStore;
use App\Plugins\Models\LicenseTokenCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Untrusted token cache & transport helper in open-source Core.
 * Commercial plugins MUST independently verify raw_payload_json + signature_b64
 * against their own ionCube-encoded Ed25519 public key.
 */
final class LicenseClient
{
    public function storeSignedToken(
        string $productId,
        string $domain,
        string $rawPayloadJson,
        string $signatureBase64,
        string $keyId,
        ?Carbon $expiresAt = null,
        ?Carbon $graceUntil = null,
    ): LicenseTokenCache {
        return LicenseTokenCache::query()->updateOrCreate(
            ['product_id' => $productId],
            [
                'domain' => self::canonicalDomain($domain),
                'raw_payload_json' => $rawPayloadJson,
                'signature_b64' => $signatureBase64,
                'key_id' => $keyId,
                'fetched_at' => Carbon::now('UTC'),
                'expires_at' => $expiresAt,
                'grace_until' => $graceUntil ?? Carbon::now('UTC')->addDays(14),
            ],
        );
    }

    public function getCachedToken(string $productId): ?LicenseTokenCache
    {
        return LicenseTokenCache::query()->where('product_id', $productId)->first();
    }

    public function activateWithCloud(string $productId, string $licenseKey, string $domain): LicenseTokenCache
    {
        $baseUrl = rtrim((string) config('services.novera_cloud.url', 'https://cloud.novera.ir'), '/');
        $timeout = (int) config('services.novera_cloud.timeout', 10);

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->post("{$baseUrl}/api/v1/cloud/licenses/activate", [
                'product_id' => $productId,
                'license_key' => trim($licenseKey),
                'domain' => self::canonicalDomain($domain),
            ]);

        if (! $response->successful()) {
            $detail = $response->json('detail') ?? $response->json('message') ?? "HTTP {$response->status()}";
            throw new RuntimeException("خطا در فعال‌سازی لایسنس: {$detail}");
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        app(SettingsStore::class)->set(
            scope: 'license',
            key: 'license_key',
            value: trim($licenseKey),
            type: 'secret',
            scopeId: $productId,
        );

        return $this->persistCloudResponse($productId, $domain, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistCloudResponse(string $productId, string $domain, array $data): LicenseTokenCache
    {
        /** @var array<string, mixed> $tokenData */
        $tokenData = is_array($data['token'] ?? null) ? $data['token'] : $data;
        $rawPayload = $tokenData['raw_payload_json'] ?? null;
        $signature = $tokenData['signature_b64'] ?? null;
        $keyId = $tokenData['key_id'] ?? null;

        if (! is_string($rawPayload) || ! is_string($signature) || ! is_string($keyId)) {
            throw new RuntimeException('پاسخ سرور لایسنس نامعتبر است.');
        }

        $rawExpires = $tokenData['expires_at'] ?? $data['expires_at'] ?? null;
        $rawGrace = $tokenData['grace_until'] ?? $data['grace_until'] ?? null;

        /** @var mixed $decodedPayload */
        $decodedPayload = json_decode($rawPayload, true);
        $payloadExpires = is_array($decodedPayload) && is_int($decodedPayload['expires_at'] ?? null)
            ? Carbon::createFromTimestampUTC($decodedPayload['expires_at'])
            : null;
        $payloadGrace = is_array($decodedPayload) && is_int($decodedPayload['grace_until'] ?? null)
            ? Carbon::createFromTimestampUTC($decodedPayload['grace_until'])
            : null;

        $expiresAt = is_string($rawExpires) ? Carbon::parse($rawExpires) : $payloadExpires;
        $graceUntil = is_string($rawGrace) ? Carbon::parse($rawGrace) : $payloadGrace;

        return $this->storeSignedToken(
            productId: $productId,
            domain: $domain,
            rawPayloadJson: $rawPayload,
            signatureBase64: $signature,
            keyId: $keyId,
            expiresAt: $expiresAt,
            graceUntil: $graceUntil,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function checkLatestRelease(string $productId): array
    {
        $baseUrl = rtrim((string) config('services.novera_cloud.url', 'https://cloud.novera.ir'), '/');
        $timeout = (int) config('services.novera_cloud.timeout', 10);
        $licenseKey = app(SettingsStore::class)->get('license', 'license_key', scopeId: $productId);

        $request = Http::timeout($timeout)->acceptJson();
        if (is_string($licenseKey) && $licenseKey !== '') {
            $request = $request->withHeaders(['X-License-Key' => $licenseKey]);
        }

        $response = $request->get("{$baseUrl}/api/v1/cloud/releases/{$productId}/latest");
        if (! $response->successful()) {
            throw new RuntimeException("خطا در بررسی نسخه جدید: HTTP {$response->status()}");
        }

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];

        return $json;
    }

    public function refreshAll(): int
    {
        $refreshed = 0;
        $settings = app(SettingsStore::class);

        foreach (LicenseTokenCache::query()->get() as $cached) {
            try {
                $licenseKey = $settings->get('license', 'license_key', scopeId: $cached->product_id);
                if (! is_string($licenseKey) || $licenseKey === '') {
                    continue;
                }

                $this->activateWithCloud($cached->product_id, $licenseKey, $cached->domain);
                $refreshed++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $refreshed;
    }

    public static function canonicalDomain(string $host): string
    {
        $clean = strtolower(trim($host));
        $clean = (string) preg_replace('#^https?://#', '', $clean);
        $clean = explode('/', $clean)[0];
        $clean = explode(':', $clean)[0];

        return str_starts_with($clean, 'www.') ? substr($clean, 4) : $clean;
    }

    public static function isStagingOrLocalDomain(string $host): bool
    {
        $domain = self::canonicalDomain($host);

        return $domain === 'localhost'
            || $domain === '127.0.0.1'
            || str_ends_with($domain, '.local')
            || str_ends_with($domain, '.test')
            || str_starts_with($domain, 'staging.')
            || str_starts_with($domain, 'dev.');
    }
}
