<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Backend;

enum BackendEndpoint: string
{
    case PULL = '/cms-integrations/pull-synchronization';
    case PUSH = '/cms-integrations/push-api';
    case PUSH_ENABLED = '/cms-integrations/push-api/enabled';
    case RENDER = '/cms-integrations/render-script';
    case LANGUAGE = '/cms-integrations/visitor-disclosure-language-settings';
}
