<?php

use App\Http\Controllers\LessonController;
use App\Http\Controllers\SectionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;

Route::middleware(['gateway.auth'])->group(function () {
    Route::post('/courses', [CourseController::class, 'store']);
    Route::patch('/courses/{course}', [CourseController::class, 'update']);
    Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
    Route::post('/courses/{course}/restore', [CourseController::class, 'restore']);
    Route::delete('/courses/{course}/force', [CourseController::class, 'forceDelete']);

    Route::prefix('courses/{course:slug}')->group(function () {
        Route::post('/sections', [SectionController::class, 'store']);
        Route::patch('/sections/reorder', [SectionController::class, 'reorder']);
        Route::patch('/sections/{section}', [SectionController::class, 'update'])->scopeBindings();
        Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->scopeBindings();
    });

    Route::prefix('sections/{section}')->group(function () {
        Route::post('/lessons', [LessonController::class, 'store']);
        Route::patch('/lessons/reorder', [LessonController::class, 'reorder']);
        Route::patch('/lessons/{lesson}', [LessonController::class, 'update'])->scopeBindings();
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->scopeBindings();
    });
});

// Route::get('/courses', [CourseController::class, 'index']);
// Route::get('/courses/{course}', [CourseController::class, 'show']);