<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Error;

use Kladero\VeraTag\Domain\Value\CompatibilityStatus;

/** The code is the HTTP status of the backend response, or 0 when there was none. */
final class BackendFailure extends \RuntimeException
{
    public function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?CompatibilityStatus $compatibility = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
