<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum LanguageMode: string
{
    case VISITOR_PREFERRED = 'visitor_preferred';
    case SERVER_PREFERRED = 'server_preferred';
}
