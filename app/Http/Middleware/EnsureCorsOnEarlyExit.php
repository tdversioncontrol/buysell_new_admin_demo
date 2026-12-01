<?php

namespace App\Http\Middleware;

use Closure;
use Fruitcake\Cors\CorsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safety net for code paths that call $response->send() + exit() inside a controller
 * (e.g. ResponseService). Those responses never travel back through HandleCors, so they
 * would leave without CORS headers.
 *
 * header_register_callback() runs right before PHP flushes headers, so it still fires after
 * exit(). The headers themselves come from CorsService, the same code HandleCors uses, and
 * are only added when none were sent, so normal responses never get duplicates.
 * Only one callback can be registered per request.
 */
class EnsureCorsOnEarlyExit
{
    public function handle(Request $request, Closure $next): Response
    {
        $paths = array_filter((array) config('cors.paths'), 'is_string');

        if ($request->headers->has('Origin') && ! $request->isMethod('OPTIONS') && $paths && $request->is($paths)) {
            header_register_callback(function () use ($request) {
                foreach (headers_list() as $sent) {
                    if (stripos($sent, 'Access-Control-Allow-Origin:') === 0) {
                        return; // HandleCors (or something else) already handled it.
                    }
                }

                $cors = app(CorsService::class);
                $cors->setOptions(config('cors', []));
                $response = $cors->addActualRequestHeaders(new Response(), $request);

                foreach ($response->headers->allPreserveCaseWithoutCookies() as $name => $values) {
                    foreach ($values as $value) {
                        header("{$name}: {$value}", false);
                    }
                }
            });
        }

        return $next($request);
    }
}
