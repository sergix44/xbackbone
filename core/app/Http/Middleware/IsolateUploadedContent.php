<?php

namespace XBB\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an uploaded file from acting as a page of this instance. The browser would
 * run the scripts of an HTML, SVG or XML upload with the session of whoever opens it,
 * so everything that is not known to be passive is sandboxed: it is still shown, but
 * without scripts and in an origin of its own.
 */
class IsolateUploadedContent
{
    /**
     * Types without scripts. PDFs run theirs inside the browser's own viewer, which
     * does not open in a sandbox.
     */
    private const string PASSIVE_TYPES = '~^(?:(?:image|video|audio)/(?!.*(?:svg|xml))[\w.+-]+|application/pdf)$~i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        if (! preg_match(self::PASSIVE_TYPES, (string) $response->headers->get('Content-Type'))) {
            $response->headers->set('Content-Security-Policy', 'sandbox');
        }

        return $response;
    }
}
