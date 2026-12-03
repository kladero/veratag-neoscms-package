<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum CompatibilityStatus: string
{
    case OK = 'ok';
    case UPDATE_REQUIRED = 'update_required';
    case DISABLED = 'disabled';
}
