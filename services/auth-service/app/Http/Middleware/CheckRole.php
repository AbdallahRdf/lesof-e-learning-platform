<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use ValueError;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roleStrings  Accepts multiple roles (e.g., 'admin', 'moderator')
     */
    public function handle(Request $request, Closure $next, string ...$roleStrings): Response
    {
        try {
            // Convert the strings from the route into actual Role Enum instances
            $requiredRoles = array_map(fn($role) => Role::from($role), $roleStrings);
        } catch (ValueError $e) {
            // This catches developer typos in routes/api.php
            throw new \InvalidArgumentException("Code Error: Invalid role defined in route middleware: " . $e->getMessage());
        }

        $headerRole = $request->header('X-User-Role');

        try {
            // If the header is missing or not a valid Enum value, ValueError is thrown.
            $userRole = Role::from($headerRole);
        } catch (ValueError $e) {
            // If the role is invalid, they are Forbidden.
            abort(403, 'Forbidden: Invalid or missing role identity.');
        }

        if (!in_array($userRole, $requiredRoles, true)) {
            abort(403, 'Forbidden: You do not have the required permissions.');
        }

        return $next($request);
    }
}