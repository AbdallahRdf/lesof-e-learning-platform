<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Internal endpoint — called by Auth Service during registration, not exposed via Gateway
Route::post('/users', [UserController::class , 'store'])->middleware('service.auth');

// HYBRID: Accessible by Gateway (Users) OR Internal Services
Route::get('/users/{user}', [UserController::class , 'show'])->middleware('origin.auth');

Route::middleware('gateway.headers')->group(function () {
    Route::get('/users', [UserController::class , 'index']);
    Route::put('/users/{user}', [UserController::class , 'update']);
    Route::delete('/users/{user}', [UserController::class , 'destroy']);
});