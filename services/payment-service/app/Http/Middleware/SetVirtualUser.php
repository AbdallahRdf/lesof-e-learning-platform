<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SetVirtualUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $headerId = $request->header('x-user-id');
        $headerRole = $request->header('x-user-role');

        // If no headers are passed, it's a guest. Proceed normally.
        if (!$headerId && !$headerRole) {
            return $next($request);
        }

        // If headers are passed, they MUST be valid.
        if (!Str::isUuid($headerId)) {
            // We abort here because malformed headers are a protocol violation.
            Log::warning('Identity Context Anomaly: Invalid ID provided by gateway.', [
                'provided_user_id' => $headerId,
                'provided_role' => $headerRole,
                'endpoint' => $request->fullUrl(),
                'ip' => $request->ip(),
            ]);
            abort(403, 'Invalid identity context: Malformed UUID.');
        }

        try {
            Auth::setUser(new GenericUser([
                'id' => $headerId,
                'role' => Role::from($headerRole),
            ]));
        } catch (\ValueError $e) {
            // The role was invalid
            Log::warning('Identity Context Anomaly: Invalid role provided by gateway.', [
                'provided_role' => $headerRole,
                'provided_user_id' => $headerId,
                'endpoint' => $request->fullUrl(),
                'ip' => $request->ip(),
            ]);
            abort(403, 'Invalid identity context: Unsupported role.');
        }

        return $next($request);
    }
}
