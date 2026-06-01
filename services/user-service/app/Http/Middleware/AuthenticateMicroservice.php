<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMicroservice
{
    /**
     * Handle an incoming request.
     * @param string $mode Options: 'internal', 'gateway', 'hybrid'
     */
    public function handle(Request $request, Closure $next, string $mode): Response
    {
        $hasInternal = $this->isValidInternal($request);
        $hasGateway = $this->isValidGateway($request);

        return match ($mode) {
            'internal' => $this->handleInternal($request, $next, $hasInternal),
            'gateway' => $this->handleGateway($request, $next, $hasGateway),
            'hybrid' => $this->handleHybrid($request, $next, $hasInternal, $hasGateway),
            default => abort(500, "Invalid middleware mode: {$mode}"),
        };
    }

    private function handleInternal($request, $next, $isValid): Response
    {
        if (!$isValid)
            abort(403, 'Internal service access only.');
        return $next($request);
    }

    private function handleGateway($request, $next, $isValid): Response
    {
        if (!$isValid)
            abort(403, 'Gateway authentication headers missing.');

        $this->authenticateGatewayUser($request);
        return $next($request);
    }

    private function handleHybrid($request, $next, $hasInternal, $hasGateway): Response
    {
        if ($hasInternal)
            return $next($request);

        if ($hasGateway) {
            $this->authenticateGatewayUser($request);
            return $next($request);
        }

        abort(403, 'Authentication required (Internal Token or Gateway Headers).');
    }

    // --- Helpers ---

    private function isValidInternal(Request $request): bool
    {
        $token = $request->header('x-internal-service-token');
        $secret = config('services.internal.token');
        return $token && $secret && hash_equals($secret, $token);
    }

    private function isValidGateway(Request $request): bool
    {
        return $request->hasHeader('x-user-id') &&
            $request->hasHeader('x-user-role') &&
            $request->hasHeader('x-user-email') &&
            $request->hasHeader('x-user-first-name') &&
            $request->hasHeader('x-user-last-name');
    }

    private function authenticateGatewayUser(Request $request): void
    {
        $headerId = $request->header('x-user-id');
        $headerRole = $request->header('x-user-role');
        $headerEmail = $request->header('x-user-email');
        $headerFirstName = $request->header('x-user-first-name');
        $headerLastName = $request->header('x-user-last-name');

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
                'role' => Role::from($headerRole)->value,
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
    }
}