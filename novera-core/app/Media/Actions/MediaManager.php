<?php

declare(strict_types=1);

namespace App\Media\Actions;

use App\Media\Domain\MediaSecurityGuard;
use App\Media\Models\MediaFile;
use App\Media\Models\MediaUsage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class MediaManager
{
    public function storeRaw(
        string $originalName,
        string $detectedMime,
        string $rawContent,
        string $disk = 'public',
        string $visibility = 'public',
        ?string $altText = null,
        ?int $uploadedBy = null,
    ): MediaFile {
        $extension = MediaSecurityGuard::assertSafeUpload($originalName, $detectedMime, $rawContent);
        $content = $extension === 'svg' ? MediaSecurityGuard::sanitizeSvg($rawContent) : $rawContent;

        $path = sprintf('media/%s/%s.%s', date('Y/m'), Str::uuid()->toString(), $extension);
        Storage::disk($disk)->put($path, $content);

        return MediaFile::query()->create([
            'disk' => $disk,
            'visibility' => $visibility,
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $detectedMime,
            'extension' => $extension,
            'size_bytes' => strlen($content),
            'alt_text' => $altText,
            'checksum_sha256' => hash('sha256', $content),
            'uploaded_by' => $uploadedBy,
        ]);
    }

    public function attachUsage(MediaFile $file, string $usableType, string $usableId, string $field = 'default'): MediaUsage
    {
        return MediaUsage::query()->firstOrCreate([
            'media_file_id' => $file->id,
            'usable_type' => $usableType,
            'usable_id' => $usableId,
            'field' => $field,
        ]);
    }

    public function delete(MediaFile $file, bool $force = false): void
    {
        if (! $force && $file->usages()->exists()) {
            throw new RuntimeException("Media file [{$file->id}] is currently in use and cannot be deleted without force.");
        }

        Storage::disk($file->disk)->delete($file->path);
        $file->delete();
    }
}
