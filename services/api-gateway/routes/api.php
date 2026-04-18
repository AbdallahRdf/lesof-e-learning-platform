<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProxyController;

Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('/register', [ProxyController::class, 'proxyToAuth']);
    Route::post('/login', [ProxyController::class, 'proxyToAuth']);
    Route::post('/refresh', [ProxyController::class, 'proxyToAuth']);
    Route::post('/forgot-password', [ProxyController::class, 'proxyToAuth']);
    Route::post('/reset-password', [ProxyController::class, 'proxyToAuth']);
});

Route::middleware(['gateway.auth', 'throttle:api', 'gateway.state'])->group(function () {

    Route::any('/auth/{path?}', [ProxyController::class, 'proxyToAuth'])->where('path', '.*');
    Route::any('/accounts/{path?}', [ProxyController::class, 'proxyToAuth'])->where('path', '.*');

    Route::any('/users/{path?}', [ProxyController::class, 'proxyToUser'])->where('path', '.*');

    // Route::any('/courses/{path?}', [ProxyController::class, 'proxyToCourse'])->where('path', '.*');

    // Route::any('/contests/{path?}', [ProxyController::class, 'proxyToContest'])->where('path', '.*');

    // Route::any('/payments/{path?}', [ProxyController::class, 'proxyToPayment'])->where('path', '.*');
});