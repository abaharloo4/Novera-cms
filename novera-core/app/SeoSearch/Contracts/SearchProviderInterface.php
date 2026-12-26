<?php

declare(strict_types=1);

namespace App\SeoSearch\Contracts;

interface SearchProviderInterface
{
    public function index(
        string $documentType,
        string $documentId,
        string $locale,
        string $title,
        string $slug,
        string $body,
        string $url,
    ): void;

    public function remove(string $documentType, string $documentId, ?string $locale = null): void;

    /**
     * @return list<array{document_type: string, document_id: string, title: string, url: string, score: int}>
     */
    public function search(string $query, string $locale = 'fa', ?string $documentType = null, int $limit = 20): array;

    /**
     * @return list<string>
     */
    public function suggest(string $prefix, string $locale = 'fa', int $limit = 8): array;
}
