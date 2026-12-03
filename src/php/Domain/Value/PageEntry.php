<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class PageEntry
{
    /**
     * @param list<ContentItemEntry> $content
     */
    public function __construct(
        public string $pageUrl,
        public array $content
    ) {
    }
}
