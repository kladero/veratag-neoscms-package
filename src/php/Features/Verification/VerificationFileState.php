<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Verification;

final readonly class VerificationFileState
{
    public function __construct(public bool $exists, public string $token, public string $url)
    {
    }
}
