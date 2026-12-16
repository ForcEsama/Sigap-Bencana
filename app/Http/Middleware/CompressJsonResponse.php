<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressJsonResponse
{
    private const MINIMUM_BYTES = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $content = $response->getContent();
        $compressed = gzencode($content, 6);

        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $response->headers->set('Vary', 'Accept-Encoding');
        $response->headers->remove('Content-MD5');

        return $response;
    }

    private function shouldCompress(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if (! $response->isSuccessful() || $response->headers->has('Content-Encoding')) {
            return false;
        }

        if (! str_contains((string) $request->headers->get('Accept-Encoding'), 'gzip')) {
            return false;
        }

        if (! preg_match('#^application/(geo\+json|json)#i', (string) $response->headers->get('Content-Type'))) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content) && strlen($content) >= self::MINIMUM_BYTES;
    }
}
