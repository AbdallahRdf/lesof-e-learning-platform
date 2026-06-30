<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProxyController;

/*
|--------------------------------------------------------------------------
| Public Routes (Throttle Only)
|--------------------------------------------------------------------------
*/

// Auth Public
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('/register', [ProxyController::class, 'proxyToAuth']);
    Route::post('/login', [ProxyController::class, 'proxyToAuth']);
    Route::post('/refresh', [ProxyController::class, 'proxyToAuth']);
    Route::post('/forgot-password', [ProxyController::class, 'proxyToAuth']);
    Route::post('/reset-password', [ProxyController::class, 'proxyToAuth']);
    Route::post('/email-verifications', [ProxyController::class, 'proxyToAuth']);
    Route::patch('/email-verifications', [ProxyController::class, 'proxyToAuth']);
});

// Course Public
Route::middleware('throttle:api')->group(function () {
    Route::get('/courses', [ProxyController::class, 'proxyToCourse']);
    Route::get('/courses/{course}', [ProxyController::class, 'proxyToCourse']);
    Route::get('/certificates/{path?}', [ProxyController::class, 'proxyToCourse'])->where('path', '.*');

    Route::get('/contests', [ProxyController::class, 'proxyToContest']);
    Route::get('/contests/{contest}', [ProxyController::class, 'proxyToContest']);
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Auth + Throttle + State)
|--------------------------------------------------------------------------
*/
Route::middleware(['gateway.auth', 'throttle:api', 'gateway.state'])->group(function () {

    // Identity & Account Proxies
    Route::any('/auth/{path?}', [ProxyController::class, 'proxyToAuth'])->where('path', '.*');
    Route::any('/accounts/{path?}', [ProxyController::class, 'proxyToAuth'])->where('path', '.*');
    Route::any('/users/{path?}', [ProxyController::class, 'proxyToUser'])->where('path', '.*');

    // Course Service Proxies (Catch-all for all protected prefixes)
    // This covers /enrollments, /sections, /lessons, /final-tests, etc.
    $coursePrefixes = [
        'admin/courses',
        'courses',
        'enrollments',
        'admin/enrollments',
        'sections',
        'lessons',
        'final-tests',
        'test-attempts'
    ];

    foreach ($coursePrefixes as $prefix) {
        Route::any("/{$prefix}/{path?}", [ProxyController::class, 'proxyToCourse'])->where('path', '.*');
    }

    // Contest Service Proxies (Catch-all for all protected prefixes)
    $contestPrefixes = [
        'admin/contests',
        'contests',
        'admin/accesses'
    ];

    foreach ($contestPrefixes as $prefix) {
        Route::any("/{$prefix}/{path?}", [ProxyController::class, 'proxyToContest'])->where('path', '.*');
    }

    // Future Services
    Route::get('/company-bank-accounts', [ProxyController::class, 'proxyToPayment']);
    Route::any('/payments/{path?}', [ProxyController::class, 'proxyToPayment'])->where('path', '.*');
    Route::any('/me/payments/{path?}', [ProxyController::class, 'proxyToPayment'])->where('path', '.*');
    Route::any('/admin/company-bank-accounts/{path?}', [ProxyController::class, 'proxyToPayment'])->where('path', '.*');
});