<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PutYourLightsOn\Datastar\Sse;
use Symfony\Component\HttpFoundation\Response;

class HandleDatastarDumps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->headers->has('Datastar-Request')) {
            return $next($request);
        }

        return app(Sse::class)->withDumper(fn(): Response => $next($request));
    }
}
