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
            !$request->hasHeader('x-user-id') ||
            !$request->hasHeader('x-user-role') ||
            !$request->hasHeader('x-session-id')
        ) {
            abort(403, 'Gateway authentication headers missing.');
        }

        Auth::setUser(new GenericUser([
            'id' => $request->header('x-user-id'),
            'role' => $request->header('x-user-role'),
            'session_id' => $request->header('x-session-id'),
        ]));

        return $next($request);
    }
}
