<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Internal endpoint — called by Auth Service during registration, not exposed via Gateway
Route::post('/users', [UserController::class , 'store'])->middleware('auth.ms:internal');

// HYBRID: Accessible by Gateway (Users) OR Internal Services
Route::get('/users/{user}', [UserController::class , 'show'])->middleware('auth.ms:hybrid');

Route::middleware('auth.ms:gateway')->group(function () {
    Route::get('/users', [UserController::class , 'index']);
    Route::put('/users/{user}', [UserController::class , 'update']);
    Route::delete('/users/{user}', [UserController::class , 'destroy']);
});