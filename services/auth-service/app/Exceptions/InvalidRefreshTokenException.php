<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InvalidRefreshTokenException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 401,
                'type' => 'UNAUTHORIZED',
                'message' => 'Invalid or expired refresh token.',
            ],
        ], 401);
    }
}
