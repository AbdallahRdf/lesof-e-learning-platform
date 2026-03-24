<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InternalServiceOnly
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $internalToken = $request->header('X-Internal-Service-Token');
        $secret = config('services.internal.token');

        if (!$internalToken || !$secret || $internalToken !== $secret) {
            abort(403, 'Unauthorized internal request.');
        }
        return $next($request);
    }
}