<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum ContentSortField: string
{
    case ADDED_ORDER = 'ADDED_ORDER';
    case CONTENT_TYPE = 'CONTENT_TYPE';
    case DISCLOSURE_TYPE = 'DISCLOSURE_TYPE';
    case PAGE_URL = 'PAGE_URL';
}
