<?php

declare(strict_types=1);

namespace App\PageBuilder\Actions;

use App\Core\Actions\AuditLogger;
use App\Core\Contracts\HookBusInterface;
use App\PageBuilder\Domain\CompilerService;
use App\PageBuilder\Models\BuilderCompiled;
use App\PageBuilder\Models\BuilderDocument;
use App\PageBuilder\Models\BuilderRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DocumentService
{
    public const int MAX_AUTOSAVES = 20;

    public function __construct(
        private readonly CompilerService $compiler,
        private readonly AuditLogger $audit,
        private readonly ?HookBusInterface $hooks = null,
    ) {}

    /**
     * @param  array<string, mixed>  $initialPayload
     */
    public function create(
        string $title,
        string $docType = 'page',
        string $locale = 'fa',
        ?string $slug = null,
        array $initialPayload = ['schema_version' => 1, 'type' => 'page', 'sections' => []],
        ?int $authorId = null,
    ): BuilderDocument {
        return DB::transaction(function () use ($title, $docType, $locale, $slug, $initialPayload, $authorId): BuilderDocument {
            $document = BuilderDocument::query()->create([
                'doc_type' => $docType,
                'locale' => $locale,
                'title' => $title,
                'slug' => $slug,
                'schema_version' => 1,
                'status' => 'draft',
            ]);

            $revision = BuilderRevision::query()->create([
                'document_id' => $document->id,
                'version' => 1,
                'json_payload' => $initialPayload,
                'author_id' => $authorId,
                'is_autosave' => false,
                'created_at' => Carbon::now('UTC'),
            ]);

            $document->update(['active_revision_id' => $revision->id]);

            return $document->fresh() ?? $document;
        });
    }

    /**
     * Save a draft/autosave revision without modifying the live published output.
     *
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(
        BuilderDocument $document,
        array $payload,
        bool $isAutosave = false,
        ?int $authorId = null,
        ?string $label = null,
        ?int $expectedVersion = null,
    ): BuilderRevision {
        if ($this->hooks !== null) {
            $errorsBefore = count($this->hooks->errors());
            /** @var mixed $filteredPayload */
            $filteredPayload = $this->hooks->applyFilters('builder.document.saving', $payload, $document, $authorId);
            $errorsAfter = $this->hooks->errors();
            if (count($errorsAfter) > $errorsBefore) {
                $latest = $errorsAfter[count($errorsAfter) - 1];
                if ($latest['hook'] === 'builder.document.saving') {
                    throw new RuntimeException($latest['message']);
                }
            }
            if (is_array($filteredPayload)) {
                /** @var array<string, mixed> $filteredPayload */
                $payload = $filteredPayload;
            }
        }

        return DB::transaction(function () use ($document, $payload, $isAutosave, $authorId, $label, $expectedVersion): BuilderRevision {
            $lockedDoc = BuilderDocument::query()->where('id', $document->id)->lockForUpdate()->firstOrFail();

            /** @var int $maxVersion */
            $maxVersion = (int) (BuilderRevision::query()
                ->where('document_id', $lockedDoc->id)
                ->max('version') ?? 0);

            if ($expectedVersion !== null && $expectedVersion !== $maxVersion) {
                throw new RuntimeException('این صفحه توسط کاربر دیگری تغییر کرده است. لطفاً صفحه را تازه‌سازی کنید.');
            }

            $revision = BuilderRevision::query()->create([
                'document_id' => $lockedDoc->id,
                'version' => $maxVersion + 1,
                'json_payload' => $payload,
                'author_id' => $authorId,
                'label' => $label,
                'is_autosave' => $isAutosave,
                'created_at' => Carbon::now('UTC'),
            ]);

            $lockedDoc->update(['active_revision_id' => $revision->id]);

            if ($isAutosave) {
                $keepIds = BuilderRevision::query()
                    ->where('document_id', $lockedDoc->id)
                    ->where('is_autosave', true)
                    ->orderByDesc('id')
                    ->limit(self::MAX_AUTOSAVES)
                    ->pluck('id')
                    ->all();

                $pruneQuery = BuilderRevision::query()
                    ->where('document_id', $lockedDoc->id)
                    ->where('is_autosave', true)
                    ->whereNotIn('id', $keepIds);

                if ($lockedDoc->published_revision_id !== null) {
                    $pruneQuery->where('id', '!=', $lockedDoc->published_revision_id);
                }

                $pruneQuery->delete();
            }

            return $revision;
        });
    }

    public function publish(BuilderDocument $document, ?string $actorId = null): BuilderCompiled
    {
        return DB::transaction(function () use ($document, $actorId): BuilderCompiled {
            $lockedDoc = BuilderDocument::query()
                ->where('id', $document->id)
                ->lockForUpdate()
                ->firstOrFail();

            $revision = BuilderRevision::query()->findOrFail($lockedDoc->active_revision_id);
            $compiledData = $this->compiler->compile($revision->json_payload);

            $compiled = BuilderCompiled::query()->updateOrCreate(
                ['document_id' => $lockedDoc->id, 'locale' => $lockedDoc->locale],
                [
                    'compiled_html' => $compiledData['html'],
                    'compiled_css' => $compiledData['css'],
                    'dynamic_slots_json' => $compiledData['dynamic_slots'],
                    'content_hash' => $compiledData['content_hash'],
                    'compiled_at' => Carbon::now('UTC'),
                ],
            );

            $lockedDoc->update([
                'published_revision_id' => $revision->id,
                'status' => 'published',
            ]);

            $document->setRawAttributes($lockedDoc->getAttributes(), true);

            $this->audit->record(
                action: 'builder.document.published',
                entityType: 'builder_document',
                entityId: (string) $lockedDoc->id,
                after: ['revision' => $revision->version, 'hash' => $compiledData['content_hash']],
                actorType: $actorId !== null ? 'user' : 'system',
                actorId: $actorId,
            );

            return $compiled;
        });
    }

    public function getPublished(BuilderDocument $document): ?BuilderCompiled
    {
        return BuilderCompiled::query()
            ->where('document_id', $document->id)
            ->where('locale', $document->locale)
            ->first();
    }
}
