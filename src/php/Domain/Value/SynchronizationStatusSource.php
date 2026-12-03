<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum SynchronizationStatusSource: string
{
    case LOCAL_PLUGIN = 'local-plugin';
    case REMOTE_BACKEND_RESPONSE = 'remote-backend-response';
    case REMOTE_HTTP_PROTOCOL = 'remote-http-protocol';
}
