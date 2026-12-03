<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

final readonly class SettingsState
{
    public function __construct(
        public ?string $pullKey,
        public ?string $pushSecret,
        public bool $pushEnabled,
        public ?string $pushEndpoint,
        public ?string $verificationToken,
        public bool $connectedOnce,
        public ?string $nextPullAt,
        public ?string $nextRenderAt,
        public ?string $heartbeatAt,
        public ?string $authorizationAt,
        public ?string $pullStatus,
        public ?string $channelDetails,
    ) {
    }
}
