<?php

use App\Http\Controllers\ContestController;
use App\Http\Controllers\InternalContestController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ChoiceController;
use App\Http\Controllers\ContestMaterialController;
use App\Http\Controllers\ContestAccessController;
use App\Http\Controllers\ContestAttemptController;
use Illuminate\Support\Facades\Route;

Route::get('/internal/contests/{contest:id}', [InternalContestController::class, 'getCheckoutContext'])->middleware('internal.auth');

Route::middleware(['gateway.auth'])->group(function () {

    Route::get('/admin/contests', [ContestController::class, 'getAdminCatalog']);
    Route::get('/admin/contests/{contest}', [ContestController::class, 'showForAdmin']);

    Route::prefix('contests')->group(function () {
        // contest
        Route::post('/', [ContestController::class, 'store']);
        Route::post('/upload-url', [ContestController::class, 'getContestUploadUrl']);
        Route::patch('/{contest}', [ContestController::class, 'update']);
        Route::delete('/{contest}', [ContestController::class, 'destroy']);
        Route::post('/{contest}/restore', [ContestController::class, 'restore']);
        Route::delete('/{contest}/force', [ContestController::class, 'forceDelete']);

        // question
        Route::get('/{contest}/questions', [QuestionController::class, 'index']);
        Route::post('/{contest}/questions', [QuestionController::class, 'store']);
        Route::patch('/{contest}/questions/reorder', [QuestionController::class, 'reorder']);
        Route::patch('/questions/{question}', [QuestionController::class, 'update']);
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

        // choice
        Route::post('/questions/{question}/choices', [ChoiceController::class, 'store']);
        Route::patch('/questions/{question}/choices/reorder', [ChoiceController::class, 'reorder']);
        Route::patch('/choices/{choice}', [ChoiceController::class, 'update']);
        Route::delete('/choices/{choice}', [ChoiceController::class, 'destroy']);

        // contest material
        Route::post('/materials/upload-url', [ContestMaterialController::class, 'getMaterialUploadUrl']);
        Route::post('/{contest}/materials', [ContestMaterialController::class, 'store']);
        Route::delete('/materials/{material}', [ContestMaterialController::class, 'destroy']);
        Route::get('/materials/{material}/url', [ContestMaterialController::class, 'publicUrl']);

        // contest attempts
        Route::get('/{contest}/attempts', [ContestAttemptController::class, 'index']);
        Route::post('/{contest}/attempts', [ContestAttemptController::class, 'startAttempt']);
        Route::get('/attempts/{attempt}', [ContestAttemptController::class, 'show']);
        Route::post('/attempts/{attempt}/progress', [ContestAttemptController::class, 'saveQuestion']);
        Route::patch('/attempts/{attempt}', [ContestAttemptController::class, 'submitAttempt']);
    });

    // contest access (admin actions)
    Route::post('/admin/accesses', [ContestAccessController::class, 'store']);
    Route::delete('/admin/accesses/{access}', [ContestAccessController::class, 'destroy']);
});

// public endpoints for contest
Route::get('/contests', [ContestController::class, 'getPublishedContests']);
Route::get('/contests/{contest}', [ContestController::class, 'showPublishedContest']);
