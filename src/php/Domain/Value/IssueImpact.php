<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum IssueImpact: string
{
    case ACTION_REQUIRED = 'action_required';
    case ACTION_RECOMMENDED = 'action_recommended';
}
