<?php

use App\Http\Controllers\ContestController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ChoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['gateway.auth'])->group(function () {
    Route::prefix('contests')->group(function () {
        // contest
        Route::post('/', [ContestController::class, 'store']);
        Route::patch('/{contest}', [ContestController::class, 'update']);
        Route::delete('/{contest}', [ContestController::class, 'destroy']);
        Route::post('/{contest}/restore', [ContestController::class, 'restore']);
        Route::delete('/{contest}/force', [ContestController::class, 'forceDelete']);

        // question
        Route::post('/{contest}/questions', [QuestionController::class, 'store']);
        Route::patch('/{contest}/questions/reorder', [QuestionController::class, 'reorder']);
        Route::patch('/questions/{question}', [QuestionController::class, 'update']);
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

        // choice
        Route::post('/questions/{question}/choices', [ChoiceController::class, 'store']);
        Route::patch('/questions/{question}/choices/reorder', [ChoiceController::class, 'reorder']);
        Route::patch('/choices/{choice}', [ChoiceController::class, 'update']);
        Route::delete('/choices/{choice}', [ChoiceController::class, 'destroy']);
    });
});

// public endpoints for contest
Route::get('/contests', [ContestController::class, 'index']);
Route::get('/contests/{contest}', [ContestController::class, 'show']);
