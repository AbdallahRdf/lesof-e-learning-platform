<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\LoginService;
use App\Services\RefreshService;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegistrationService $registrationService): JsonResponse
    {
        $result = $registrationService->register($request->validated());

        $refresh_token = $result['refresh_token'];
        unset($result["refresh_token"]);

        $ttl = now()->diffInMinutes($result['refresh_token_expires_at']);
        unset($result["refresh_token_expires_at"]);

        $secure = app()->environment('production');

        return response()->json([
            'data' => $result
        ], 201)->cookie('refresh_token', $refresh_token, $ttl, '/', null, $secure, true);
    }

    public function login(LoginRequest $request, LoginService $loginService): JsonResponse
    {
        $result = $loginService->login($request->validated());

        $refresh_token = $result['refresh_token'];
        unset($result['refresh_token']);

        $ttl = now()->diffInMinutes($result['refresh_token_expires_at']);
        unset($result['refresh_token_expires_at']);

        $secure = app()->environment('production');

        return response()->json([
            'data' => $result
        ], 200)->cookie('refresh_token', $refresh_token, $ttl, '/', null, $secure, true);
    }

    public function refresh(Request $request, RefreshService $refreshService): JsonResponse
    {
        $result = $refreshService->refresh($request->cookie('refresh_token'));

        $refresh_token = $result['refresh_token'];
        unset($result['refresh_token']);

        $ttl = now()->diffInMinutes($result['refresh_token_expires_at']);
        unset($result['refresh_token_expires_at']);

        $secure = app()->environment('production');

        return response()->json([
            'data' => $result
        ], 200)->cookie('refresh_token', $refresh_token, $ttl, '/', null, $secure, true);
    }
}
