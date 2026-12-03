<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class EmbeddedPushStatus
{
    public function __construct(
        public bool $configured,
        public bool $enabled,
        public bool $hasSecret,
        public ?string $secretStub,
        public ?string $lastPushAttemptAt,
        public ?string $lastPushAttemptStatus,
        public ?string $lastPushAttemptStatusMessage,
        public ?string $lastSuccessfulPushAt,
        public ?string $lastSuccessfulPushMessage
    ) {
    }
}
