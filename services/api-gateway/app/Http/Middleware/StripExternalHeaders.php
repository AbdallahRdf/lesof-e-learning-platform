<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripExternalHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->remove('x-user-id');
        $request->headers->remove('x-user-role');
        $request->headers->remove('x-user-email');
        $request->headers->remove('x-user-first-name');
        $request->headers->remove('x-user-last-name');
        $request->headers->remove('x-session-id');

        return $next($request);
    }
}
