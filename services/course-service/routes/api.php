<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;

Route::prefix('courses')->middleware(['gateway.auth'])->group(function () {
    Route::post('/', [CourseController::class, 'store']);
    Route::patch('/{course}', [CourseController::class, 'update']);
    Route::delete('/{course}', [CourseController::class, 'destroy']);
    Route::post('/{course}/restore', [CourseController::class, 'restore']);
    Route::delete('/{course}/force', [CourseController::class, 'forceDelete']);
});

Route::get('/courses', [CourseController::class, 'index']);
Route::get('/courses/{course}', [CourseController::class, 'show']);