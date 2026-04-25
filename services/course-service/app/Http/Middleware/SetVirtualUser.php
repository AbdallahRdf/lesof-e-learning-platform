<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;

class SetVirtualUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasHeader('x-user-id') && $request->hasHeader('x-user-role')) {
            try {
                Auth::setUser(new GenericUser([
                    'id' => $request->header('x-user-id'),
                    'role' => Role::from($request->header('x-user-role')),
                ]));
            } catch (\ValueError $e) {
                Log::warning('Identity Context Anomaly: Invalid role provided by gateway.', [
                    'provided_role' => $request->header('x-user-role'),
                    'user_id' => $request->header('x-user-id'),
                    'endpoint' => $request->fullUrl(),
                    'ip' => $request->ip(),
                ]);
            }
        }

        return $next($request);
    }
}
