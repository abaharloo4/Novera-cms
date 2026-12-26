<?php

declare(strict_types=1);

namespace App\Content\Actions;

use App\Content\Models\Entry;
use App\Content\Models\EntryRevision;
use App\Content\Models\EntryTranslation;
use App\Content\Models\PostType;
use App\Core\Actions\AuditLogger;
use App\Core\Contracts\HookBusInterface;
use App\Localization\Domain\PersianNormalizer;
use App\PageBuilder\Domain\ContentSanitizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class EntryManager
{
    public function __construct(
        private readonly CustomFieldManager $customFields,
        private readonly HookBusInterface $hooks,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $customFieldValues
     */
    public function create(
        PostType $postType,
        string $locale,
        string $title,
        string $slug,
        ?string $contentHtml = null,
        ?string $excerpt = null,
        array $customFieldValues = [],
        string $status = 'draft',
        ?int $authorId = null,
        ?Carbon $publishedAt = null,
    ): Entry {
        $normalizedFields = $this->customFields->validateAndNormalize($postType, $customFieldValues);

        return DB::transaction(function () use (
            $postType, $locale, $title, $slug, $contentHtml, $excerpt, $normalizedFields, $status, $authorId, $publishedAt
        ): Entry {
            $entry = Entry::query()->create([
                'post_type_id' => $postType->id,
                'status' => $status,
                'author_id' => $authorId,
                'published_at' => $status === 'published' ? ($publishedAt ?? Carbon::now('UTC')) : $publishedAt,
            ]);

            $translation = EntryTranslation::query()->create([
                'entry_id' => $entry->id,
                'post_type_id' => $postType->id,
                'locale' => $locale,
                'title' => PersianNormalizer::normalize($title),
                'slug' => PersianNormalizer::normalize($slug),
                'excerpt' => $excerpt !== null ? PersianNormalizer::normalize($excerpt) : null,
                'content_html' => $contentHtml !== null ? ContentSanitizer::sanitizeHtml($contentHtml) : null,
                'custom_fields_json' => $normalizedFields,
            ]);

            $this->customFields->syncMetaIndex($entry, $locale, $postType, $normalizedFields);
            $this->createRevision($entry, $translation, $authorId);

            if ($status === 'published') {
                $this->hooks->doAction('content.entry.published', $entry, $translation);
            }

            return $entry;
        });
    }

    /**
     * @param  array<string, mixed>  $customFieldValues
     */
    public function saveTranslation(
        Entry $entry,
        string $locale,
        string $title,
        string $slug,
        ?string $contentHtml = null,
        ?string $excerpt = null,
        array $customFieldValues = [],
        ?int $authorId = null,
    ): EntryTranslation {
        /** @var PostType $postType */
        $postType = $entry->postType()->firstOrFail();
        $normalizedFields = $this->customFields->validateAndNormalize($postType, $customFieldValues);

        return DB::transaction(function () use (
            $entry, $postType, $locale, $title, $slug, $contentHtml, $excerpt, $normalizedFields, $authorId
        ): EntryTranslation {
            $translation = EntryTranslation::query()->updateOrCreate(
                ['entry_id' => $entry->id, 'locale' => $locale],
                [
                    'post_type_id' => $postType->id,
                    'title' => PersianNormalizer::normalize($title),
                    'slug' => PersianNormalizer::normalize($slug),
                    'excerpt' => $excerpt !== null ? PersianNormalizer::normalize($excerpt) : null,
                    'content_html' => $contentHtml !== null ? ContentSanitizer::sanitizeHtml($contentHtml) : null,
                    'custom_fields_json' => $normalizedFields,
                ],
            );

            $this->customFields->syncMetaIndex($entry, $locale, $postType, $normalizedFields);
            $this->createRevision($entry, $translation, $authorId);

            return $translation;
        });
    }

    public function schedule(Entry $entry, Carbon $publishAtUtc, ?string $actorId = null): Entry
    {
        $entry->update([
            'status' => 'scheduled',
            'published_at' => $publishAtUtc->copy()->setTimezone('UTC'),
        ]);

        $this->audit->record(
            action: 'content.entry.scheduled',
            entityType: 'entry',
            entityId: (string) $entry->id,
            after: ['published_at' => $publishAtUtc->toIso8601String()],
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );

        return $entry;
    }

    public function publishDueScheduled(): int
    {
        $dueEntries = Entry::query()
            ->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now('UTC'))
            ->get();

        foreach ($dueEntries as $entry) {
            $entry->update(['status' => 'published']);
            $this->hooks->doAction('content.entry.published', $entry, $entry->translation());
        }

        return $dueEntries->count();
    }

    public function restoreRevision(Entry $entry, int $version, string $locale = 'fa', ?int $authorId = null): EntryTranslation
    {
        $revision = EntryRevision::query()
            ->where('entry_id', $entry->id)
            ->where('locale', $locale)
            ->where('version', $version)
            ->firstOrFail();

        $snapshot = $revision->snapshot_json;

        /** @var array<string, mixed> $fields */
        $fields = is_array($snapshot['custom_fields'] ?? null) ? $snapshot['custom_fields'] : [];

        return $this->saveTranslation(
            entry: $entry,
            locale: $locale,
            title: is_string($snapshot['title'] ?? null) ? $snapshot['title'] : '',
            slug: is_string($snapshot['slug'] ?? null) ? $snapshot['slug'] : '',
            contentHtml: is_string($snapshot['content_html'] ?? null) ? $snapshot['content_html'] : null,
            excerpt: is_string($snapshot['excerpt'] ?? null) ? $snapshot['excerpt'] : null,
            customFieldValues: $fields,
            authorId: $authorId,
        );
    }

    private function createRevision(Entry $entry, EntryTranslation $translation, ?int $authorId): EntryRevision
    {
        /** @var int $maxVersion */
        $maxVersion = EntryRevision::query()
            ->where('entry_id', $entry->id)
            ->where('locale', $translation->locale)
            ->max('version') ?? 0;

        return EntryRevision::query()->create([
            'entry_id' => $entry->id,
            'locale' => $translation->locale,
            'version' => $maxVersion + 1,
            'snapshot_json' => [
                'title' => $translation->title,
                'slug' => $translation->slug,
                'excerpt' => $translation->excerpt,
                'content_html' => $translation->content_html,
                'custom_fields' => $translation->custom_fields_json ?? [],
            ],
            'author_id' => $authorId,
            'created_at' => Carbon::now('UTC'),
        ]);
    }
}
