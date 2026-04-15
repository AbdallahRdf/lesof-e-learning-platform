<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class VerifySession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (!Redis::exists("session:" . $request->header('X-Session-Id'))) {
                return response()->json([
                    'error' => [
                        'code' => 401,
                        'type' => 'UNAUTHORIZED',
                        'message' => 'Session is invalid or expired',
                    ],
                ], 401);
            }
        } catch (Exception $e) {
            Log::emergency('REDIS DOWN: Gateway bypassing session revocation check.', [
                'session_id' => $request->header('X-Session-Id'),
                'message' => $e->getMessage(),
            ]);
        }
        return $next($request);
    }
}
