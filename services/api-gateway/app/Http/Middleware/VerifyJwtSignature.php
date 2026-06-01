<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\Request;
use JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class VerifyJwtSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $accessToken = $request->bearerToken();
        if (!$accessToken) {
            return response()->json([
                'error' => [
                    'code' => 401,
                    'type' => 'UNAUTHORIZED',
                    'message' => 'Unauthorized',
                ],
            ], 401);
        }

        try {
            $payload = JWTAuth::setToken($accessToken)->getPayload();

            $userId = $payload->get('sub');
            $userRole = $payload->get('role');
            $userEmail = $payload->get('email');
            $firstName = $payload->get('first_name');
            $lastName = $payload->get('last_name');
            $userSessionId = $payload->get('session_id');

            $request->headers->set('x-user-id', $userId);
            $request->headers->set('x-user-role', $userRole);
            $request->headers->set('x-user-email', $userEmail);
            $request->headers->set('x-user-first-name', $firstName);
            $request->headers->set('x-user-last-name', $lastName);
            $request->headers->set('x-session-id', $userSessionId);
        } catch (Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 401,
                    'type' => 'UNAUTHORIZED',
                    'message' => 'Token is invalid or expired',
                ],
            ], 401);
        }

        return $next($request);
    }
}
