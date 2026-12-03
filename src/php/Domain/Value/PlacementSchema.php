<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class PlacementSchema
{
    public function __construct(
        public string $schemaName,
        public string $schemaVersion
    ) {
    }
}
