<?php

use App\Http\Middleware\StripExternalHeaders;
use App\Http\Middleware\VerifyJwtSignature;
use App\Http\Middleware\VerifySession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(StripExternalHeaders::class);

        $middleware->alias([
            'gateway.auth' => VerifyJwtSignature::class,
            'gateway.state' => VerifySession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Intercept the Rate Limit Exception
        $exceptions->render(fn(ThrottleRequestsException $e, $request) => response()->json([
            'code' => 429,
            'type' => 'HTTP_TOO_MANY_REQUESTS',
            'message' => 'Too many requests',
            'details' => [
                'retry_after' => $e->getHeaders()['Retry-After'] ?? null,
            ],
        ], 429));

    })->create();
