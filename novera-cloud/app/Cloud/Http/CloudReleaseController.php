<?php

declare(strict_types=1);

namespace App\Cloud\Http;

use App\Cloud\Models\CloudLicense;
use App\Cloud\Models\CloudProduct;
use App\Cloud\Models\CloudRelease;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CloudReleaseController extends Controller
{
    public function latest(Request $request, string $product): JsonResponse
    {
        $productRecord = CloudProduct::query()->where('slug', $product)->firstOrFail();
        $release = $productRecord->releases()->first();

        if ($release === null) {
            return response()->json(['message' => 'هیچ نسخه‌ای برای این محصول منتشر نشده است.'], 404);
        }

        $licenseKey = trim((string) ($request->header('X-License-Key') ?? $request->query('license_key', '')));
        $downloadUrl = null;

        if ($licenseKey !== '' && $this->hasActiveEntitlement($licenseKey, $productRecord->slug)) {
            $downloadUrl = URL::temporarySignedRoute(
                'cloud.releases.download',
                now()->addMinutes(15),
                ['release' => $release->id],
            );
        }

        return response()->json([
            'product' => $productRecord->slug,
            'version' => $release->version,
            'min_core_version' => $release->min_core_version,
            'sha256' => $release->sha256,
            'signature_b64' => $release->signature_b64,
            'key_id' => $release->key_id,
            'changelog' => $release->changelog,
            'released_at' => $release->released_at->toIso8601String(),
            'download_url' => $downloadUrl,
        ]);
    }

    public function download(CloudRelease $release): StreamedResponse
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($release->artifact_path)) {
            abort(404, 'فایل بسته یافت نشد.');
        }

        $slug = $release->product->slug ?? 'plugin';
        $filename = "{$slug}-{$release->version}.zip";

        return $disk->download($release->artifact_path, $filename);
    }

    private function hasActiveEntitlement(string $rawKey, string $productSlug): bool
    {
        $license = CloudLicense::query()
            ->where('license_key_hash', hash('sha256', $rawKey))
            ->where('status', 'active')
            ->first();

        if ($license === null) {
            return false;
        }

        if ($license->expires_at !== null && $license->expires_at->isPast()) {
            return false;
        }

        return in_array($productSlug, $license->entitlements_json, true);
    }
}
