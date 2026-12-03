<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class SlotValue
{
    public function __construct(
        public ?string $templateRef,
        public ?string $custom
    ) {
    }
}
