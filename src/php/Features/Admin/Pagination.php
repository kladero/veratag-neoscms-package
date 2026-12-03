<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

/** The page envelope the admin UI reads; the reported page number starts at zero. */
final class Pagination
{
    /**
     * @param array<array-key, mixed> $content
     * @return array<string, mixed>
     */
    public static function of(array $content, int $total, int $page, int $size): array
    {
        $pages = (int) ceil($total / $size);
        return [
            'content' => array_values($content), 'totalPages' => $pages, 'totalElements' => $total, 'pageNumber' => $page - 1,
            'pageSize' => $size, 'first' => $page === 1, 'last' => $page >= $pages, 'numberOfElements' => count($content),
            'empty' => $content === [],
        ];
    }
}
