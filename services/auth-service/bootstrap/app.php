<?php

use App\Http\Middleware\RequireGatewayHeaders;
use App\Http\Middleware\RequireInternalToken;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Client\ConnectionException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(EncryptCookies::class);

        $middleware->trustProxies([
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);
        $middleware->alias([
            'gateway.auth' => RequireGatewayHeaders::class,
            'internal.auth' => RequireInternalToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn(ValidationException $e, Request $request) => response()->json([
            'error' => [
                'code' => 422,
                'type' => 'VALIDATION_ERROR',
                'message' => 'Validation failed.',
                'details' => $e->errors(),
            ],
        ], 422));

        $exceptions->render(fn(HttpException $e, Request $request) => response()->json([
            'error' => [
                'code' => $e->getStatusCode(),
                'type' => Response::$statusTexts[$e->getStatusCode()] ?? 'HTTP_ERROR',
                'message' => $e->getMessage() ?: Response::$statusTexts[$e->getStatusCode()] ?? 'An error occurred.',
            ],
        ], $e->getStatusCode()));

        $exceptions->render(fn(ConnectionException $e, Request $request) => response()->json([
            'error' => [
                'code' => 503,
                'type' => 'SERVICE_UNAVAILABLE',
                'message' => 'A downstream service is unavailable. Please try again later.',
            ],
        ], 503));

        $exceptions->render(fn(Throwable $e, Request $request) => response()->json([
            'error' => [
                'code' => 500,
                'type' => 'SERVER_ERROR',
                'message' => $e->getMessage() ?: 'An unexpected error occurred.',
            ],
        ], 500));
    })->create();
