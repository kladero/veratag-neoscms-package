<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum SortDirection: string
{
    case ASC = 'asc';
    case DESC = 'desc';
}
