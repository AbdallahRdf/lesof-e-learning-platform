<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Internal endpoint — called by Auth Service during registration, not exposed via Gateway
Route::post('/users', [UserController::class , 'store'])->middleware('service.auth');

Route::middleware('gateway.headers')->group(function () {
    Route::get('/users', [UserController::class , 'index']);
    Route::get('/users/{user}', [UserController::class , 'show']);
    Route::put('/users/{user}', [UserController::class , 'update']);
    Route::delete('/users/{user}', [UserController::class , 'destroy']);
});