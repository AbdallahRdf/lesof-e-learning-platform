<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AccountDeactivatedException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 403,
                'type' => 'FORBIDDEN',
                'message' => 'Your account has been deactivated. Please contact support for assistance.',
            ],
        ], 403);
    }
}
