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

        $filtered = array_values(array_filter($entries, static function (array $item) use ($postType, $term, $author): bool {
            if ($postType !== '' && ($item['post_type'] ?? '') !== $postType) {
                return false;
            }
            if ($term !== '') {
                $terms = is_array($item['terms'] ?? null) ? $item['terms'] : [];
                if (! in_array($term, $terms, true)) {
                    return false;
                }
            }
            if ($author !== '' && (string) ($item['author'] ?? '') !== $author) {
                return false;
            }

            return true;
        }));

        $orderByRaw = is_string($params['orderby'] ?? null) ? strtolower($params['orderby']) : 'date';
        $orderBy = in_array($orderByRaw, self::ALLOWED_ORDER_BY, true) ? $orderByRaw : 'date';
        $desc = strtolower(is_string($params['order'] ?? null) ? $params['order'] : 'desc') !== 'asc';

        usort($filtered, static function (array $a, array $b) use ($orderBy, $desc): int {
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
        $offset = is_numeric($params['offset'] ?? null)
            ? max(0, (int) $params['offset'])
            : ($page - 1) * $perPage;

        $items = array_slice($filtered, $offset, $perPage);
        $totalPages = (int) max(1, (int) ceil($total / $perPage));

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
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
}
