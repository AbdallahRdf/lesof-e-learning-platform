<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeRequestOrigin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Check for Internal Service Token (S2S - Service to Service)
        $internalToken = $request->header('X-Internal-Service-Token');
        $secret = config('services.internal.token');

        if (!$secret || !$internalToken || $internalToken !== $secret) {
            // 2. Check for Gateway Headers (C2S - Client to Service)
            $userId = $request->header('X-User-Id');
            $userRole = $request->header('X-User-Role');

            if ($userId && $userRole) {
                $virtualUser = new GenericUser([
                    'id' => $userId,
                    'role' => $userRole
                ]);

                Auth::setUser($virtualUser);

                return $next($request);
            }

            // 3. If neither entrance worked
            abort(403, 'Unauthorized: Invalid request origin or missing credentials.');
        }

        // Tag the request so the Controller knows it's an internal call if needed
        // $request->attributes->add(['is_internal' => true]);
        return $next($request);
    }
}