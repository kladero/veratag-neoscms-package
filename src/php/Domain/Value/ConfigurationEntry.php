<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class ConfigurationEntry
{
    /**
     * @param list<ContentIssue> $issues
     * @param list<string> $placementRefs
     * @param array<string,array<string,SlotValue>> $slots
     */
    public function __construct(
        public string $name,
        public array $issues,
        public array $placementRefs,
        public array $slots
    ) {
    }
}
