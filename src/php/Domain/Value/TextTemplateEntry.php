<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class TextTemplateEntry
{
    /**
     * @param list<ContentIssue> $issues
     * @param array<string,string> $texts
     */
    public function __construct(
        public string $name,
        public array $issues,
        public array $texts
    ) {
    }
}
