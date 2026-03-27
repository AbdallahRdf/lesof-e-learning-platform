<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            abort(401, 'Gateway authentication headers missing.');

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

        abort(401, 'Authentication required (Internal Token or Gateway Headers).');
    }

    // --- Helpers ---

    private function isValidInternal(Request $request): bool
    {
        $token = $request->header('X-Internal-Service-Token');
        $secret = config('services.internal.token');
        return $token && $secret && hash_equals($secret, $token);
    }

    private function isValidGateway(Request $request): bool
    {
        return $request->hasHeader('X-User-Id') && $request->hasHeader('X-User-Role');
    }

    private function authenticateGatewayUser(Request $request): void
    {
        Auth::setUser(new GenericUser([
            'id' => $request->header('X-User-Id'),
            'role' => $request->header('X-User-Role')
        ]));
    }
}