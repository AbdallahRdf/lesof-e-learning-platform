<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireGatewayHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            !$request->hasHeader('X-User-Id') ||
            !$request->hasHeader('X-User-Role') ||
            !$request->hasHeader('X-Session-Id')
        ) {
            abort(403, 'Gateway authentication headers missing.');
        }

        return $next($request);
    }
}
