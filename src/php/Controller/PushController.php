<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Features\Push\PushReceiver;
use Neos\Flow\Annotations as Flow;

/** Public receiver of vera[tag] push instructions, authenticated by the push secret. */
class PushController extends JsonResponses
{
    public function __construct(protected readonly PushReceiver $receiver)
    {
    }

    #[Flow\SkipCsrfProtection]
    public function receiveAction(): string
    {
        if (!$this->receiver->enabled()) {
            return $this->error(403, 'veratag_push_api_disabled', 'Push receiving is disabled.');
        }
        $request = $this->request->getHttpRequest();
        if (!$this->receiver->authorized($request->getHeaderLine('Authorization'))) {
            return $this->error(401, 'veratag_push_api_unauthorized', 'Invalid push API credential.');
        }
        return $this->respond(fn (): array => $this->receiver->receive((string) $request->getBody()));
    }
}
