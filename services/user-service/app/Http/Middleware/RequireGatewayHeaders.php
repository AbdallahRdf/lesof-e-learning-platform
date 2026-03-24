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
        if (!$request->hasHeader('X-User-Id') || !$request->hasHeader('X-User-Role')) {
            abort(403, 'Missing gateway headers.');
        }

        $virtualUser = new GenericUser([
            'id' => $request->header('X-User-Id'),
            'role' => $request->header('X-User-Role')
        ]);

        Auth::setUser($virtualUser);

        return $next($request);
    }
}