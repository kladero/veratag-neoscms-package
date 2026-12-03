<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum HostSetupState: string
{
    case OK = 'ok';
    case WARNING = 'warning';
    case ACTION_REQUIRED = 'action_required';
}
