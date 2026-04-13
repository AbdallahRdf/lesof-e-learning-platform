<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        Auth::setUser(new GenericUser([
            'id' => $request->header('X-User-Id'),
            'role' => $request->header('X-User-Role'),
            'session_id' => $request->header('X-Session-Id'),
        ]));

        return $next($request);
    }
}
