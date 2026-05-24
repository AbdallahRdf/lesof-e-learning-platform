<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Internal endpoint — called by Auth Service during registration, not exposed via Gateway
Route::post('/users', [UserController::class, 'store'])->middleware('auth.ms:internal');

Route::middleware('auth.ms:gateway')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users/upload-url', [UserController::class, 'generateUploadUrl']);
    Route::put('/users/{user}', [UserController::class, 'update']);
});

// HYBRID: Accessible by Gateway (Users) OR Internal Services
Route::get('/users/{user}', [UserController::class, 'show'])->middleware('auth.ms:hybrid');