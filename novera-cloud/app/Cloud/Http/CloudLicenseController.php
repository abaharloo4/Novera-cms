<?php

declare(strict_types=1);

namespace App\Cloud\Http;

use App\Cloud\Actions\LicenseIssuer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class CloudLicenseController extends Controller
{
    public function __construct(
        private readonly LicenseIssuer $issuer,
    ) {}

    public function activate(Request $request): JsonResponse
    {
        /** @var array{license_key: string, domain: string, product_id?: string|null} $data */
        $data = $request->validate([
            'license_key' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
            'product_id' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $token = $this->issuer->activate(
                rawKey: $data['license_key'],
                host: $data['domain'],
                requiredProductId: $data['product_id'] ?? null,
                rejectExpired: true,
            );

            return response()->json([
                'status' => 'activated',
                'token' => $token,
                'expires_at' => $token['expires_at'],
                'grace_until' => $token['grace_until'],
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function refresh(Request $request): JsonResponse
    {
        return $this->activate($request);
    }

    public function deactivate(Request $request): JsonResponse
    {
        /** @var array{license_key: string, domain: string} $data */
        $data = $request->validate([
            'license_key' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->issuer->deactivate($data['license_key'], $data['domain']);
        } catch (RuntimeException $e) {
            Log::warning('cloud.license.deactivate_failed', [
                'domain' => $data['domain'],
                'ip' => $request->ip(),
                'reason' => $e->getMessage(),
            ]);

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        Log::info('cloud.license.deactivated', [
            'domain' => $data['domain'],
            'ip' => $request->ip(),
        ]);

        return response()->json(['status' => 'deactivated']);
    }

    public function health(): JsonResponse
    {
        return response()->json(['service' => 'novera-cloud', 'status' => 'ok']);
    }
}
