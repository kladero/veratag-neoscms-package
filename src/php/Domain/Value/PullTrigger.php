<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum PullTrigger: string
{
    case API_KEY_SAVED = 'api_key_saved';
    case MANUAL = 'manual';
    case SCHEDULED = 'scheduled';
}
