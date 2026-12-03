<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class ChannelPaths
{
    public function __construct(
        public string $channelDashboardPath,
        public string $channelDisclosureConfigurationsPath,
        public string $channelDisclosureTextTemplatesPath,
        public string $channelDisclosurePlacementsPath,
        public string $channelContentManagementPath,
        public string $channelSettingsPath
    ) {
    }
}
