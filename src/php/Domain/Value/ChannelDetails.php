<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class ChannelDetails
{
    public function __construct(
        public ?string $displayName,
        public ChannelPaths $paths,
        public VisitorLanguageSettings $language,
        public ?EmbeddedPushStatus $pushApiStatus
    ) {
    }
}
