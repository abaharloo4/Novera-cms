<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Dynamic;

final class QueryBuilderService
{
    /** @var list<string> */
    private const array ALLOWED_ORDER_BY = ['id', 'title', 'date'];

    /**
     * Filter, sort, and paginate a list of entry records using safe allowlisted criteria.
     *
     * @param  list<array<string, mixed>>  $entries
     * @param  array<string, mixed>  $params
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function query(array $entries, array $params): array
    {
        $postType = is_string($params['post_type'] ?? null) ? trim($params['post_type']) : '';
        $term = is_string($params['term'] ?? null) ? trim($params['term']) : '';
        $author = is_scalar($params['author'] ?? null) ? (string) $params['author'] : '';
        $includeIds = $this->normalizeScalarList($params['include_ids'] ?? null);
        $excludeIds = $this->normalizeScalarList($params['exclude_ids'] ?? null);
        $excludeTerms = $this->normalizeScalarList($params['exclude_terms'] ?? null);
        $excludeAuthors = $this->normalizeScalarList($params['exclude_authors'] ?? null);

        $filtered = array_values(array_filter($entries, static function (array $item) use (
            $postType,
            $term,
            $author,
            $includeIds,
            $excludeIds,
            $excludeTerms,
            $excludeAuthors,
        ): bool {
            $id = is_scalar($item['id'] ?? null) ? (string) $item['id'] : '';
            if ($includeIds !== [] && ! in_array($id, $includeIds, true)) {
                return false;
            }
            if ($excludeIds !== [] && in_array($id, $excludeIds, true)) {
                return false;
            }
            if ($postType !== '' && ($item['post_type'] ?? '') !== $postType) {
                return false;
            }
            $terms = is_array($item['terms'] ?? null) ? array_map('strval', $item['terms']) : [];
            if ($term !== '' && ! in_array($term, $terms, true)) {
                return false;
            }
            if ($excludeTerms !== [] && array_intersect($terms, $excludeTerms) !== []) {
                return false;
            }
            $itemAuthor = is_scalar($item['author'] ?? null) ? (string) $item['author'] : '';
            if ($author !== '' && $itemAuthor !== $author) {
                return false;
            }
            if ($excludeAuthors !== [] && in_array($itemAuthor, $excludeAuthors, true)) {
                return false;
            }

            return true;
        }));

        $orderByRaw = is_string($params['orderby'] ?? null) ? strtolower($params['orderby']) : 'date';
        $orderBy = in_array($orderByRaw, self::ALLOWED_ORDER_BY, true) ? $orderByRaw : 'date';
        $desc = strtolower(is_string($params['order'] ?? null) ? $params['order'] : 'desc') !== 'asc';
        $stickyFirst = ! empty($params['sticky_first']);

        usort($filtered, static function (array $a, array $b) use ($orderBy, $desc, $stickyFirst): int {
            if ($stickyFirst) {
                $sa = ! empty($a['sticky']) ? 1 : 0;
                $sb = ! empty($b['sticky']) ? 1 : 0;
                if ($sa !== $sb) {
                    return $sb <=> $sa;
                }
            }

            $va = $a[$orderBy] ?? '';
            $vb = $b[$orderBy] ?? '';
            $cmp = is_numeric($va) && is_numeric($vb)
                ? ((float) $va <=> (float) $vb)
                : strcmp(is_scalar($va) ? (string) $va : '', is_scalar($vb) ? (string) $vb : '');

            return $desc ? -$cmp : $cmp;
        });

        $total = count($filtered);
        $perPage = is_numeric($params['limit'] ?? null) ? max(1, min(100, (int) $params['limit'])) : 6;
        $page = is_numeric($params['page'] ?? null) ? max(1, (int) $params['page']) : 1;
        $baseOffset = is_numeric($params['offset'] ?? null) ? max(0, (int) $params['offset']) : 0;
        $effectiveTotal = max(0, $total - $baseOffset);
        $totalPages = (int) max(1, (int) ceil($effectiveTotal / $perPage));
        $sliceOffset = $baseOffset + (($page - 1) * $perPage);

        $items = array_slice($filtered, $sliceOffset, $perPage);

        return [
            'items' => $items,
            'total' => $effectiveTotal,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Resolve an alternate Loop Item template for position N (1-indexed).
     *
     * @param  array<int, string>  $alternates
     */
    public function resolveAlternateTemplate(int $position, array $alternates, string $defaultTemplateId): string
    {
        return is_string($alternates[$position] ?? null) && $alternates[$position] !== ''
            ? $alternates[$position]
            : $defaultTemplateId;
    }

    /**
     * Build a deterministic fragment cache key scoped by locale, page, auth state, and query params.
     *
     * @param  array<string, mixed>  $params
     */
    public function cacheKey(array $params, string $locale = 'fa', int $page = 1, bool $authenticated = false): string
    {
        ksort($params);
        $hash = hash('sha256', json_encode($params, JSON_THROW_ON_ERROR));
        $authFlag = $authenticated ? 'auth' : 'guest';

        return "novera:pb:query:{$locale}:{$authFlag}:p{$page}:{$hash}";
    }

    /**
     * @return list<string>
     */
    private function normalizeScalarList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $val) {
            if (is_scalar($val) && (string) $val !== '') {
                $out[] = (string) $val;
            }
        }

        return $out;
    }
}
