<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class PlacementEntry
{
    /**
     * @param list<ContentIssue> $issues
     * @param array<string,string> $slotBindings
     */
    public function __construct(
        public string $name,
        public array $issues,
        public PlacementSchema $schema,
        public RenderScriptRequirement $renderScript,
        public JsonObject $rawParams,
        public array $slotBindings
    ) {
    }
}
