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
        $headerEmail = $request->header('x-user-email');
        $headerFirstName = $request->header('x-user-first-name');
        $headerLastName = $request->header('x-user-last-name');

        // If no headers are passed, it's a guest. Proceed normally.
        if (!$headerId && !$headerRole && !$headerEmail && !$headerFirstName && !$headerLastName) {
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

        if (empty($headerEmail) || empty($headerFirstName) || empty($headerLastName)) {
            // We abort here because malformed headers are a protocol violation.
            Log::warning('Identity Context Anomaly: Missing user data provided by gateway.', [
                'provided_user_id' => $headerId,
                'provided_role' => $headerRole,
                'provided_email' => $headerEmail,
                'provided_first_name' => $headerFirstName,
                'provided_last_name' => $headerLastName,
                'endpoint' => $request->fullUrl(),
                'ip' => $request->ip(),
            ]);
            abort(403, 'Invalid identity context: Missing user data.');
        }

        try {
            Auth::setUser(new GenericUser([
                'id' => $headerId,
                'role' => Role::from($headerRole),
                'email' => $headerEmail,
                'first_name' => $headerFirstName,
                'last_name' => $headerLastName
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
