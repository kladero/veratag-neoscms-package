<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class ContentIssue
{
    public function __construct(
        public ?int $id,
        public string $reason,
        public IssueImpact $impact,
        public string $message,
        public ?string $detectedAt
    ) {
    }
}
