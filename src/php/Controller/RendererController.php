<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Features\Renderer\RendererCache;
use Neos\Flow\Mvc\Controller\ActionController;

/** Serves the cached render scripts from the site's own origin. */
class RendererController extends ActionController
{
    /** @var list<string> The media types a client may ask for. */
    protected $supportedMediaTypes = ['application/javascript', 'text/javascript'];

    public function __construct(protected readonly RendererCache $renderers)
    {
    }

    public function showAction(string $fileName): string
    {
        $script = preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.js\z/', $fileName) === 1 ? $this->renderers->read($fileName) : null;
        $this->response->setHttpHeader('X-Content-Type-Options', 'nosniff');
        if ($script === null) {
            $this->response->setStatusCode(404);
            $this->response->setContentType('text/plain; charset=utf-8');
            return 'Not found';
        }
        $this->response->setContentType('application/javascript; charset=utf-8');
        // The address carries the content hash, so a changed script has a new address.
        $this->response->setHttpHeader('Cache-Control', 'public, max-age=31536000, immutable');
        return $script;
    }
}
