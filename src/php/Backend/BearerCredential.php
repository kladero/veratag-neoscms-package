<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Backend;

use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use SensitiveParameter;

final readonly class BearerCredential
{
    public function __construct(#[SensitiveParameter] public string $value)
    {
        if ($value === '' || preg_match('/[\x00-\x20\x7F]/', $value) === 1) {
            throw new ProtocolViolation('Invalid bearer credential.');
        }
    }
}
