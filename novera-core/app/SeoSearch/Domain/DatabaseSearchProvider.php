<?php

declare(strict_types=1);

namespace App\SeoSearch\Domain;

use App\Localization\Domain\PersianNormalizer;
use App\SeoSearch\Contracts\SearchProviderInterface;
use App\SeoSearch\Models\SearchIndexEntry;

final class DatabaseSearchProvider implements SearchProviderInterface
{
    public function index(
        string $documentType,
        string $documentId,
        string $locale,
        string $title,
        string $slug,
        string $body,
        string $url,
    ): void {
        SearchIndexEntry::query()->updateOrCreate(
            [
                'document_type' => $documentType,
                'document_id' => $documentId,
                'locale' => $locale,
            ],
            [
                'title' => PersianNormalizer::normalize($title),
                'normalized_title' => PersianNormalizer::forSearch($title),
                'normalized_slug' => PersianNormalizer::forSearch($slug),
                'normalized_body' => PersianNormalizer::forSearch(strip_tags($body)),
                'url' => $url,
            ],
        );
    }

    public function remove(string $documentType, string $documentId, ?string $locale = null): void
    {
        $query = SearchIndexEntry::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId);

        if ($locale !== null) {
            $query->where('locale', $locale);
        }

        $query->delete();
    }

    public function search(string $query, string $locale = 'fa', ?string $documentType = null, int $limit = 20): array
    {
        $needle = PersianNormalizer::forSearch($query);

        if ($needle === '') {
            return [];
        }

        $builder = SearchIndexEntry::query()
            ->where('locale', $locale)
            ->where(static function ($q) use ($needle): void {
                $like = '%'.$needle.'%';
                $q->where('normalized_title', 'like', $like)
                    ->orWhere('normalized_slug', 'like', $like)
                    ->orWhere('normalized_body', 'like', $like);
            });

        if ($documentType !== null) {
            $builder->where('document_type', $documentType);
        }

        $rows = $builder->limit($limit * 3)->get();
        $scored = [];

        foreach ($rows as $row) {
            $score = 0;
            if ($row->normalized_title === $needle || $row->normalized_slug === $needle) {
                $score += 100;
            } elseif (str_contains($row->normalized_title, $needle)) {
                $score += 60;
            }
            if (str_contains($row->normalized_slug, $needle)) {
                $score += 40;
            }
            if ($row->normalized_body !== null && str_contains($row->normalized_body, $needle)) {
                $score += 20;
            }

            $scored[] = [
                'document_type' => $row->document_type,
                'document_id' => $row->document_id,
                'title' => $row->title,
                'url' => $row->url,
                'score' => $score,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    public function suggest(string $prefix, string $locale = 'fa', int $limit = 8): array
    {
        $needle = PersianNormalizer::forSearch($prefix);

        if ($needle === '') {
            return [];
        }

        /** @var list<string> $titles */
        $titles = SearchIndexEntry::query()
            ->where('locale', $locale)
            ->where('normalized_title', 'like', $needle.'%')
            ->limit($limit)
            ->pluck('title')
            ->values()
            ->all();

        return $titles;
    }
}
