<?php

use App\Http\Middleware\AuthorizeRequestOrigin;
use App\Http\Middleware\InternalServiceOnly;
use App\Http\Middleware\RequireGatewayHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'gateway.headers' => RequireGatewayHeaders::class,
            'service.auth' => InternalServiceOnly::class,
            'origin.auth' => AuthorizeRequestOrigin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'error' => [
                    'code'    => 422,
                    'type'    => 'VALIDATION_ERROR',
                    'message' => 'Validation failed.',
                    'details' => $e->errors(),
                ],
            ], 422);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            return response()->json([
                'error' => [
                    'code'    => $e->getStatusCode(),
                    'type'    => Response::$statusTexts[$e->getStatusCode()] ?? 'HTTP_ERROR',
                    'message' => $e->getMessage() ?: Response::$statusTexts[$e->getStatusCode()] ?? 'An error occurred.',
                ],
            ], $e->getStatusCode());
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            return response()->json([
                'error' => [
                    'code'    => 500,
                    'type'    => 'SERVER_ERROR',
                    'message' => 'An unexpected error occurred.',
                ],
            ], 500);
        });
    })->create();