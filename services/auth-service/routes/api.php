<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

Route::post('/auth/email-verifications', [EmailVerificationController::class, 'request']);
Route::patch('/auth/email-verifications', [EmailVerificationController::class, 'complete']);

Route::middleware('gateway.auth')->group(function () {
    Route::delete('/auth/logout', [AuthController::class, 'logout']);

    Route::patch('/accounts/{account}/status', [AccountController::class, 'updateStatus']);
    Route::delete('/accounts/{account}', [AccountController::class, 'deleteAccount']);
});
