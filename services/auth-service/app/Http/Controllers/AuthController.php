<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\Auth\LoginService;
use App\Services\Auth\LogoutService;
use App\Services\Auth\PasswordResetService;
use App\Services\Auth\RefreshService;
use App\Services\Auth\RegistrationService;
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

    public function forgotPassword(ForgotPasswordRequest $request, PasswordResetService $passwordResetService): JsonResponse
    {
        $passwordResetService->requestReset($request->validated());

        return response()->json([
            'message' => 'If that email address exists in our system, we have sent a password reset link.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request, PasswordResetService $passwordResetService): JsonResponse
    {
        $passwordResetService->resetPassword($request->validated());

        return response()->json([
            'message' => 'Your password has been successfully reset. Please log in with your new credentials.',
        ]);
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
