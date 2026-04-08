<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InvalidResetTokenException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 422,
                'type' => 'INVALID_RESET_TOKEN',
                'message' => 'This password reset link is invalid or has expired.',
            ],
        ], 422);
    }
}
