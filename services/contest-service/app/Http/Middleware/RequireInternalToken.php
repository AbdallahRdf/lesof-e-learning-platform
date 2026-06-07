<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireInternalToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('x-internal-service-token');
        $secret = config('services.internal.token');

        if (!$token || !$secret || !hash_equals($secret, $token))
            abort(403, 'Access denied. Only internal services can perform this action.');

        return $next($request);
    }
}
