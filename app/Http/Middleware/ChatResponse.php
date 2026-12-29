<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Commands answer in plain text, replies contain names from the url so they must never render as html.
 */
class ChatResponse
{
    // Nightbot rejects 400 characters and up.
    private const MAX_LENGTH = 399;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->setContent(mb_strimwidth(mb_scrub((string) $response->getContent()), 0, self::MAX_LENGTH, '...'));
        $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
