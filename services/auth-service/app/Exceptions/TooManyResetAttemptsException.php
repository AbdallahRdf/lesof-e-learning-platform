<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TooManyResetAttemptsException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 429,
                'type' => 'TOO_MANY_REQUESTS',
                'message' => 'You can only request a password reset once per minute.',
            ],
        ], 429);
    }
}
