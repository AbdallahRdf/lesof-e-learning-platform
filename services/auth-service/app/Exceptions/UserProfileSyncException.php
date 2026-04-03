<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class UserProfileSyncException extends Exception
{
    /**
     * Render the exception as an HTTP response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 502,
                'type' => 'BAD_GATEWAY',
                'message' => 'Identity created, but profile synchronization failed. Please try again.',
            ],
        ], 502);
    }
}
