<?php

declare(strict_types=1);

namespace App\PageBuilder\Http;

use App\Http\Controllers\Controller;
use App\Media\Actions\MediaManager;
use App\Media\Models\MediaFile;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Actions\EditLockService;
use App\PageBuilder\Actions\PrivatePreviewTokenService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\PageBuilder\Domain\PublishQualityChecker;
use App\PageBuilder\Models\BuilderDocument;
use App\PageBuilder\Models\BuilderRevision;
use App\Plugins\Registries\ExtensionRegistry;
use App\Themes\ViewModels\PageViewModel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

final class PageBuilderController extends Controller
{
    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly DocumentService $documents,
        private readonly ExtensionRegistry $extensions,
    ) {}

    public function edit(Request $request, BuilderDocument $document): View
    {
        $this->authorizeBuilder($request, 'builder.edit');

        $revision = $document->active_revision_id !== null
            ? BuilderRevision::query()->find($document->active_revision_id)
            : null;

        $payload = $revision !== null
            ? $revision->json_payload
            : ['schema_version' => 3, 'type' => $document->doc_type, 'sections' => []];

        /** @var list<string> $bundles */
        $bundles = [];
        foreach ($this->extensions->all('editor_bundles') as $entry) {
            if (is_array($entry) && is_string($entry['definition'] ?? null)) {
                $bundles[] = $entry['definition'];
            }
        }

        return view('builder.editor', [
            'title' => $document->title.' — ویرایشگر نوورا',
            'direction' => $document->locale === 'en' ? 'ltr' : 'rtl',
            'pluginEditorBundles' => $bundles,
            'builderConfig' => [
                'documentId' => $document->id,
                'documentTitle' => $document->title,
                'document' => $payload,
                'blocks' => $this->blocks->toEditorMetadata(),
                'draftUrl' => route('novera.builder.draft', $document),
                'publishUrl' => route('novera.builder.publish', $document),
                'unpublishUrl' => route('novera.builder.unpublish', $document),
                'renderUrl' => route('novera.builder.render', $document),
                'revisionsUrl' => route('novera.builder.revisions.index', $document),
                'previewUrl' => route('novera.builder.preview', $document),
                'lockHeartbeatUrl' => route('novera.builder.lock.heartbeat', $document),
                'lockTakeOverUrl' => route('novera.builder.lock.takeover', $document),
                'lockReleaseUrl' => route('novera.builder.lock.release', $document),
                'previewTokenUrl' => route('novera.builder.preview-token', $document),
                'mediaListUrl' => route('novera.builder.media.index'),
                'mediaUploadUrl' => route('novera.builder.media.store'),
                'elementorPreviewUrl' => route('novera.builder.import.elementor.preview'),
                'elementorImportUrl' => route('novera.builder.import.elementor.store'),
                'csrfToken' => csrf_token(),
            ],
        ]);
    }

    public function preview(Request $request, BuilderDocument $document, CompilerService $compiler): View
    {
        $this->authorizeBuilder($request, 'builder.edit');

        $revision = $document->active_revision_id !== null
            ? BuilderRevision::query()->find($document->active_revision_id)
            : null;

        $payload = $revision !== null
            ? $revision->json_payload
            : ['schema_version' => 3, 'type' => $document->doc_type, 'sections' => []];

        $compiled = $compiler->compile($payload);
        $page = new PageViewModel(
            title: '[پیش‌نمایش] '.$document->title,
            slug: $document->slug ?? 'preview',
            locale: $document->locale,
            direction: $document->locale === 'en' ? 'ltr' : 'rtl',
            compiledHtml: $compiled['html'],
            compiledCss: $compiled['css'],
        );

        return view('novera-default::layouts.app', [
            'page' => $page,
        ]);
    }

    public function saveDraft(Request $request, BuilderDocument $document): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');

        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'document' => ['required', 'array'],
            'is_autosave' => ['sometimes', 'boolean'],
            'expected_version' => ['sometimes', 'integer', 'min:1'],
        ]);

        /** @var array<string, mixed> $docPayload */
        $docPayload = $validated['document'];
        $userId = $request->user()->getAuthIdentifier();

        try {
            $docPayload = app(DocumentSchemaValidator::class)->validate($docPayload, $this->blocks);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'ساختار سند صفحه‌ساز نامعتبر است: '.$e->getMessage(),
            ], 422);
        }

        try {
            $revision = $this->documents->saveDraft(
                document: $document,
                payload: $docPayload,
                isAutosave: (bool) ($validated['is_autosave'] ?? false),
                authorId: is_numeric($userId) ? (int) $userId : null,
                expectedVersion: isset($validated['expected_version']) ? (int) $validated['expected_version'] : null,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'status' => 'saved',
            'revision_id' => $revision->id,
            'version' => $revision->version,
        ]);
    }

    public function publish(Request $request, BuilderDocument $document): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.publish');

        if ($request->has('document')) {
            /** @var array<string, mixed> $docPayload */
            $docPayload = $request->input('document');
            $userId = $request->user()->getAuthIdentifier();

            try {
                $docPayload = app(DocumentSchemaValidator::class)->validate($docPayload, $this->blocks);
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'message' => 'ساختار سند صفحه‌ساز نامعتبر است: '.$e->getMessage(),
                ], 422);
            }

            $this->documents->saveDraft(
                document: $document,
                payload: $docPayload,
                isAutosave: false,
                authorId: is_numeric($userId) ? (int) $userId : null,
            );
        }

        $actorId = $request->user()->getAuthIdentifier();
        try {
            $compiled = $this->documents->publish(
                document: $document,
                actorId: is_scalar($actorId) ? (string) $actorId : null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'خطا در کامپایل سند صفحه‌ساز: '.$e->getMessage(),
            ], 422);
        }

        $activeRev = $document->active_revision_id !== null
            ? BuilderRevision::query()->find($document->active_revision_id)
            : null;
        $quality = app(PublishQualityChecker::class)->check(
            $activeRev !== null ? $activeRev->json_payload : ['sections' => []],
        );

        return response()->json([
            'status' => 'published',
            'content_hash' => $compiled->content_hash,
            'quality_warnings' => $quality['warnings'],
        ]);
    }

    public function lockHeartbeat(Request $request, BuilderDocument $document, EditLockService $locks): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $result = $locks->heartbeat($document->id, (int) $user->id, $user->name);

        return response()->json($result, $result['acquired'] ? 200 : 423);
    }

    public function lockTakeOver(Request $request, BuilderDocument $document, EditLockService $locks): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $result = $locks->takeOver($document->id, (int) $user->id, $user->name);

        return response()->json($result);
    }

    public function lockRelease(Request $request, BuilderDocument $document, EditLockService $locks): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $locks->release($document->id, (int) $user->id);

        return response()->json(['status' => 'released']);
    }

    public function createPreviewToken(Request $request, BuilderDocument $document): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');
        $service = $this->previewTokenService();
        $token = $service->generate($document->id, ttlSeconds: 3600);

        return response()->json([
            'token' => $token,
            'url' => route('novera.builder.shared-preview', ['document' => $document->id, 'token' => $token]),
        ]);
    }

    public function sharedPreview(Request $request, BuilderDocument $document, CompilerService $compiler): View
    {
        $token = is_string($request->query('token')) ? $request->query('token') : '';
        abort_unless($this->previewTokenService()->verify($document->id, $token), 403);

        $revision = $document->active_revision_id !== null
            ? BuilderRevision::query()->find($document->active_revision_id)
            : null;

        $payload = $revision !== null
            ? $revision->json_payload
            : ['schema_version' => 2, 'type' => $document->doc_type, 'sections' => []];

        $compiled = $compiler->compile($payload);
        $page = new PageViewModel(
            title: '[پیش‌نمایش خصوصی] '.$document->title,
            slug: $document->slug ?? 'preview',
            locale: $document->locale,
            direction: $document->locale === 'en' ? 'ltr' : 'rtl',
            compiledHtml: $compiled['html'],
            compiledCss: $compiled['css'],
        );

        return view('novera-default::layouts.app', [
            'page' => $page,
        ]);
    }

    private function previewTokenService(): PrivatePreviewTokenService
    {
        $secret = (string) config('app.key', 'novera-preview-fallback-secret');

        return new PrivatePreviewTokenService($secret);
    }

    public function render(Request $request, BuilderDocument $document, CompilerService $compiler): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');

        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'document' => ['required', 'array'],
        ]);

        try {
            $compiled = $compiler->compile($validated['document'], previewMode: true);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'خطا در کامپایل پیش‌نمایش: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'html' => $compiled['html'],
            'css' => $compiled['css'],
            'content_hash' => $compiled['content_hash'],
        ]);
    }

    public function revisions(Request $request, BuilderDocument $document): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');

        $items = BuilderRevision::query()
            ->where('document_id', $document->id)
            ->orderByDesc('version')
            ->limit(50)
            ->get(['id', 'version', 'label', 'is_autosave', 'author_id', 'created_at']);

        return response()->json([
            'items' => $items,
            'active_revision_id' => $document->active_revision_id,
            'published_revision_id' => $document->published_revision_id,
        ]);
    }

    public function restoreRevision(Request $request, BuilderDocument $document, BuilderRevision $revision): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');
        abort_unless($revision->document_id === $document->id, 404);

        $userId = $request->user()->getAuthIdentifier();
        $newRevision = $this->documents->saveDraft(
            document: $document,
            payload: $revision->json_payload,
            isAutosave: false,
            authorId: is_numeric($userId) ? (int) $userId : null,
            label: "بازگردانی از نسخه {$revision->version}",
        );

        return response()->json([
            'status' => 'restored',
            'revision_id' => $newRevision->id,
            'version' => $newRevision->version,
            'document' => $newRevision->json_payload,
        ]);
    }

    public function unpublish(Request $request, BuilderDocument $document): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.publish');

        $document->update(['status' => 'draft']);

        return response()->json([
            'status' => 'draft',
        ]);
    }

    public function mediaList(Request $request): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');

        $search = trim((string) $request->query('q', ''));
        $query = MediaFile::query()->orderByDesc('id');

        if ($search !== '') {
            $query->where('original_name', 'like', "%{$search}%");
        }

        $items = $query->limit(48)->get()->map(static fn (MediaFile $file): array => [
            'id' => $file->id,
            'name' => $file->original_name,
            'alt' => $file->alt_text ?? '',
            'mime' => $file->mime_type,
            'url' => Storage::disk($file->disk)->url($file->path),
        ])->all();

        return response()->json(['items' => $items]);
    }

    public function mediaUpload(Request $request, MediaManager $media): JsonResponse
    {
        $this->authorizeBuilder($request, 'builder.edit');

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $uploaded = $request->file('file');
        if ($uploaded === null) {
            return response()->json(['message' => 'فایل ارسال نشده است.'], 422);
        }

        $rawContent = $uploaded->get();
        $userId = $request->user()->getAuthIdentifier();

        $record = $media->storeRaw(
            originalName: $uploaded->getClientOriginalName(),
            detectedMime: $uploaded->getMimeType() ?? 'application/octet-stream',
            rawContent: $rawContent,
            altText: is_string($request->input('alt')) ? $request->input('alt') : null,
            uploadedBy: is_numeric($userId) ? (int) $userId : null,
        );

        return response()->json([
            'id' => $record->id,
            'name' => $record->original_name,
            'alt' => $record->alt_text ?? '',
            'mime' => $record->mime_type,
            'url' => Storage::disk($record->disk)->url($record->path),
        ], 201);
    }

    private function authorizeBuilder(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission($permission), 403);
    }
}
