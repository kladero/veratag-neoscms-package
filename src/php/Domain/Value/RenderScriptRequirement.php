<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class RenderScriptRequirement
{
    public function __construct(
        public string $fileName,
        public string $scriptReleaseVersion
    ) {
    }
}
