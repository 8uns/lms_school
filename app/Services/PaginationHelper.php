<?php

declare(strict_types=1);

namespace App\Services;

class PaginationHelper
{
    public const DEFAULT_PER_PAGE = 15;

    public static function resolvePage(mixed $raw): int
    {
        if (is_numeric($raw)) {
            $page = (int) $raw;
            return $page > 0 ? $page : 1;
        }
        return 1;
    }

    /**
     * Menghitung metadata paginasi tervalidasi (aman terhadap page di luar rentang).
     *
     * @param array<string, mixed> $query Parameter filter yang dipertahankan di link halaman.
     * @return array{
     *   page: int,
     *   per_page: int,
     *   total: int,
     *   total_pages: int,
     *   offset: int,
     *   from: int,
     *   to: int,
     *   base_path: string,
     *   query: array<string, string>
     * }
     */
    public static function build(int $total, int $page, int $perPage, string $basePath, array $query = []): array
    {
        $safeTotal = max(0, $total);
        $safePerPage = max(1, min(50, $perPage));
        $totalPages = max(1, (int) ceil($safeTotal / $safePerPage));
        $safePage = max(1, min($totalPages, $page));
        $offset = ($safePage - 1) * $safePerPage;

        $from = $safeTotal > 0 ? $offset + 1 : 0;
        $to = $safeTotal > 0 ? min($safeTotal, $offset + $safePerPage) : 0;

        $cleanQuery = [];
        foreach ($query as $k => $v) {
            if (!is_string($k) || $k === 'page') {
                continue;
            }
            $strVal = is_scalar($v) ? trim((string) $v) : '';
            if ($strVal !== '') {
                $cleanQuery[$k] = $strVal;
            }
        }

        return [
            'page' => $safePage,
            'per_page' => $safePerPage,
            'total' => $safeTotal,
            'total_pages' => $totalPages,
            'offset' => $offset,
            'from' => $from,
            'to' => $to,
            'base_path' => $basePath,
            'query' => $cleanQuery,
        ];
    }

    public static function pageUrl(array $pagination, int $targetPage): string
    {
        $query = is_array($pagination['query'] ?? null) ? $pagination['query'] : [];
        if ($targetPage > 1) {
            $query['page'] = (string) $targetPage;
        }
        $baseUrl = base_url((string) ($pagination['base_path'] ?? '/'));
        if (empty($query)) {
            return $baseUrl;
        }
        return $baseUrl . '?' . http_build_query($query);
    }
}
