<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Media\Actions\MediaManager;
use App\Media\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

final class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));
        $paginator = MediaFile::query()->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(static fn (MediaFile $file): array => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size_bytes' => $file->size_bytes,
                'alt_text' => $file->alt_text,
                'url' => Storage::disk($file->disk)->url($file->path),
            ])->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, string $media): Response
    {
        $file = MediaFile::query()->findOrFail((int) $media);

        return response()->json([
            'data' => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size_bytes' => $file->size_bytes,
                'alt_text' => $file->alt_text,
                'url' => Storage::disk($file->disk)->url($file->path),
            ],
        ]);
    }

    public function store(Request $request, MediaManager $manager): Response
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $uploaded = $request->file('file');
        if ($uploaded === null) {
            return response()->json(['message' => 'No file provided.'], 422);
        }

        $userId = $request->user()?->getAuthIdentifier();
        $record = $manager->storeRaw(
            originalName: $uploaded->getClientOriginalName(),
            detectedMime: $uploaded->getMimeType() ?? 'application/octet-stream',
            rawContent: $uploaded->get(),
            altText: is_string($request->input('alt_text')) ? $request->input('alt_text') : null,
            uploadedBy: is_numeric($userId) ? (int) $userId : null,
        );

        return response()->json([
            'data' => [
                'id' => $record->id,
                'original_name' => $record->original_name,
                'mime_type' => $record->mime_type,
                'size_bytes' => $record->size_bytes,
                'url' => Storage::disk($record->disk)->url($record->path),
            ],
        ], 201);
    }
}
