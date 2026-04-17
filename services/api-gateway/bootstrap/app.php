<?php

use App\Http\Middleware\StripExternalHeaders;
use App\Http\Middleware\VerifyJwtSignature;
use App\Http\Middleware\VerifySession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        //
    })->create();
