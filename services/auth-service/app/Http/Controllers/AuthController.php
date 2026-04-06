<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\LoginService;
use App\Services\LogoutService;
use App\Services\RefreshService;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegistrationService $registrationService): JsonResponse
    {
        return $this->respondWithAuthCookie(
            $registrationService->register($request->validated()),
            201
        );
    }

    public function login(LoginRequest $request, LoginService $loginService): JsonResponse
    {
        return $this->respondWithAuthCookie(
            $loginService->login($request->validated())
        );
    }

    public function refresh(Request $request, RefreshService $refreshService): JsonResponse
    {
        return $this->respondWithAuthCookie(
            $refreshService->refresh($request->cookie('refresh_token'))
        );
    }

    public function logout(Request $request, LogoutService $logoutService): Response
    {
        $logoutService->logout($request->header('X-User-Id'), $request->header('X-Session-Id'));
        return response()->noContent()->withoutCookie('refresh_token');
    }

    protected function respondWithAuthCookie(array $result, int $status = 200): JsonResponse
    {
        $refreshToken = $result['refresh_token'];
        $ttl = now()->diffInMinutes($result['refresh_token_expires_at']);

        unset($result['refresh_token'], $result['refresh_token_expires_at']);

        return response()
            ->json(['data' => $result], $status)
            ->cookie(
                'refresh_token',
                $refreshToken,
                $ttl,
                '/',
                null,
                app()->environment('production'),
                true // HttpOnly
            );
    }
}
