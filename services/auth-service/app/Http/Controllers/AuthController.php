<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;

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
}
