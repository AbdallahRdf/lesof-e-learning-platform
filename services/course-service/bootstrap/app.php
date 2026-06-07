<?php

use App\Http\Middleware\RequireInternalToken;
use App\Http\Middleware\SetVirtualUser;
use Illuminate\Http\Request;
use App\Http\Middleware\RequireGatewayHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SetVirtualUser::class);

        $middleware->alias([
            'gateway.auth' => RequireGatewayHeaders::class,
            'internal.auth' => RequireInternalToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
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

        $exceptions->render(fn(Throwable $e, Request $request) => response()->json([
            'error' => [
                'code' => 500,
                'type' => 'SERVER_ERROR',
                'message' => $e->getMessage() ?: 'An unexpected error occurred.',
            ],
        ], 500));
    })->create();
