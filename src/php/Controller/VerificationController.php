<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Features\Verification\VerificationService;
use Neos\Flow\Mvc\Controller\ActionController;

class VerificationController extends ActionController
{
    /** @var list<string> The media types a client may ask for. */
    protected $supportedMediaTypes = ['text/plain'];

    public function __construct(protected readonly VerificationService $verification)
    {
    }

    public function showAction(string $token): string
    {
        $this->response->setContentType('text/plain; charset=utf-8');
        $this->response->setHttpHeader('Cache-Control', 'no-store');
        $this->response->setHttpHeader('X-Content-Type-Options', 'nosniff');
        if (!$this->verification->matches($token)) {
            $this->response->setStatusCode(404);
            return 'Not found';
        }
        return $token;
    }
}
