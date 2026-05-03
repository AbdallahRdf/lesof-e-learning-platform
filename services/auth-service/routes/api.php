<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

Route::delete('/auth/logout', [AuthController::class, 'logout'])
    ->middleware('gateway.auth');

Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

// Internal endpoint — called by other services, not exposed via Gateway
Route::get('/accounts/{account}', [AccountController::class, 'show'])
    ->middleware('internal.auth');

Route::patch('/accounts/{account}/status', [AccountController::class, 'updateStatus'])
    ->middleware('gateway.auth');

Route::delete('/accounts/{account}', [AccountController::class, 'deleteAccount'])
    ->middleware('gateway.auth');