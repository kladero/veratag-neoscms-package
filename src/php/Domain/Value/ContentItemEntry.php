<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class ContentItemEntry
{
    /**
     * @param list<ContentIssue> $issues
     */
    public function __construct(
        public string $contentId,
        public string $contentType,
        public string $contentHtmlTag,
        public JsonObject|JsonList|string|int|float|bool|null $contentDisplay,
        public ?string $disclosureType,
        public ?string $configurationRef,
        public ?bool $shouldBeDisclosed,
        public array $issues
    ) {
    }
}
