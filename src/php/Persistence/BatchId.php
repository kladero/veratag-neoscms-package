<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

final readonly class BatchId
{
    public function __construct(public int $value)
    {
    }
}
