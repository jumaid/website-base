<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class Pagination
{
    public static function perPage(Request $request, int $default = 15, int $max = 100): int
    {
        $requested = (int) $request->integer('per_page', $default);

        if ($requested < 1) {
            return $default;
        }

        return min($requested, $max);
    }

    /**
     * Compact paginator payload for storefront pages (relative prev/next URLs keep the query string).
     *
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @param  array<int, TItem>  $data
     * @return array{data: array<int, TItem>, current_page: int, last_page: int, total: int, from: int|null, to: int|null, prev_page_url: string|null, next_page_url: string|null}
     */
    public static function storefront(LengthAwarePaginator $paginator, array $data): array
    {
        return [
            'data' => $data,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'prev_page_url' => self::relativeUrl($paginator->previousPageUrl()),
            'next_page_url' => self::relativeUrl($paginator->nextPageUrl()),
        ];
    }

    /**
     * Path + query of an absolute URL.
     */
    public static function relativeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $parts = parse_url($url);

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
