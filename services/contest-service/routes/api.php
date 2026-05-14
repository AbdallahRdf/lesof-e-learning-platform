<?php

use App\Http\Controllers\ContestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['gateway.auth'])->group(function () {
    // contest
    Route::post('/contests', [ContestController::class, 'store']);
    Route::patch('/contests/{contest}', [ContestController::class, 'update']);
    Route::delete('/contests/{contest}', [ContestController::class, 'destroy']);
    Route::post('/contests/{contest}/restore', [ContestController::class, 'restore']);
    Route::delete('/contests/{contest}/force', [ContestController::class, 'forceDelete']);
});

// public endpoints for contest
Route::get('/contests', [ContestController::class, 'index']);
Route::get('/contests/{contest}', [ContestController::class, 'show']);
