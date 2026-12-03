<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Frontend;

use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Adds the disclosure data and render scripts to public HTML pages that have disclosed content. */
final class DisclosureMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly DisclosureResolver $resolver)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $path = $request->getUri()->getPath();
        if (
            $request->getMethod() !== 'GET' || $response->getStatusCode() !== 200
            || stripos($response->getHeaderLine('Content-Type'), 'text/html') === false
            || preg_match('#\A/(neos|veratag|_Resources)(/|\z)#i', $path) === 1
        ) {
            return $response;
        }
        $html = (string) $response->getBody();
        $head = stripos($html, '</head>');
        if ($head === false || strripos($html, '</body>') === false || str_contains($html, 'id="disclosure-data"')) {
            return $response->withBody(Utils::streamFor($html));
        }
        $origin = $request->getUri()->getScheme() . '://' . $request->getUri()->getAuthority();
        $language = preg_match('/<html[^>]*\slang="([A-Za-z-]+)"/i', $html, $match) === 1 ? $match[1] : '';
        $result = $this->resolver->resolve($origin, $origin . $path, $language, $request->getHeaderLine('Accept-Language'));
        if ($result === null) {
            return $response->withBody(Utils::streamFor($html));
        }
        $json = json_encode($result['data'], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $html = substr_replace($html, '<script type="application/json" id="disclosure-data">' . $json . '</script>', $head, 0);
        $tags = '';
        foreach ($result['scripts'] as $file => $hash) {
            $tags .= '<script defer src="/veratag/v1/render-scripts?fileName=' . rawurlencode($file) . '&amp;v=' . $hash . '"></script>';
        }
        $body = strripos($html, '</body>');
        if ($body !== false) {
            $html = substr_replace($html, $tags, $body, 0);
        }
        // Disclosure language can depend on the visitor, so shared caches must not reuse the page.
        return $response->withoutHeader('Content-Length')->withHeader('Cache-Control', 'private, no-store')
            ->withAddedHeader('Vary', 'Accept-Language')->withBody(Utils::streamFor($html));
    }
}
