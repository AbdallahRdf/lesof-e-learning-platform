<?php

use App\Http\Controllers\AdminEnrollmentController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\InternalCourseController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonProgressController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\TestAttemptController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseFinalTestController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ChoiceController;

Route::get('/internal/courses/{course:id}', [InternalCourseController::class, 'getCheckoutContext'])->middleware('internal.auth');

Route::middleware(['gateway.auth'])->group(function () {

    // course
    Route::get('/admin/courses', [CourseController::class, 'getAdminCatalog']);
    Route::get('/admin/courses/{course}', [CourseController::class, 'showForAdmin']);
    Route::post('/courses', [CourseController::class, 'store']);
    Route::post('/courses/upload-url', [CourseController::class, 'getCourseUploadUrl']);
    Route::patch('/courses/{course}', [CourseController::class, 'update']);
    Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
    Route::post('/courses/{course}/restore', [CourseController::class, 'restore']);
    Route::delete('/courses/{course}/force', [CourseController::class, 'forceDelete']);

    // enrollment (user actions)
    Route::post('/courses/{course}/enrollments', [EnrollmentController::class, 'store']);
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy']);

    // enrollment (admin actions)
    Route::post('/admin/enrollments', [AdminEnrollmentController::class, 'store']);
    Route::delete('/admin/enrollments/{enrollment}', [AdminEnrollmentController::class, 'destroy']);

    // course final test (admin CRUD)
    Route::prefix('courses/{course}')->group(function () {
        Route::get('/final-test', [CourseFinalTestController::class, 'show']);
        Route::post('/final-test', [CourseFinalTestController::class, 'store']);
        Route::patch('/final-test', [CourseFinalTestController::class, 'update']);
        Route::delete('/final-test', [CourseFinalTestController::class, 'destroy']);

        // section
        Route::post('/sections', [SectionController::class, 'store']);
        Route::patch('/sections/reorder', [SectionController::class, 'reorder']);
    });
    Route::patch('/sections/{section}', [SectionController::class, 'update']);
    Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

    // lesson
    Route::post('/sections/{section}/lessons/', [LessonController::class, 'store']);
    Route::patch('/sections/{section}/lessons/reorder', [LessonController::class, 'reorder']);

    Route::post('/lessons/upload-url', [LessonController::class, 'getLessonUploadUrl']);
    Route::get('/lessons/{lesson}', [LessonController::class, 'show']);
    Route::patch('/lessons/{lesson}', [LessonController::class, 'update']);
    Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy']);

    // lesson progress
    Route::patch('/lessons/{lesson}/progress', [LessonProgressController::class, 'update']);

    Route::prefix('final-tests')->group(function () {
        // question
        Route::post('/{test}/questions', [QuestionController::class, 'store']);
        Route::patch('/{test}/questions/reorder', [QuestionController::class, 'reorder']);
        Route::patch('/questions/{question}', [QuestionController::class, 'update']);
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

        // choice
        Route::post('/questions/{question}/choices', [ChoiceController::class, 'store']);
        Route::patch('/questions/{question}/choices/reorder', [ChoiceController::class, 'reorder']);
        Route::patch('/choices/{choice}', [ChoiceController::class, 'update']);
        Route::delete('/choices/{choice}', [ChoiceController::class, 'destroy']);
    });


    // test attempts
    Route::get('/courses/{course}/final-test/attempts', [TestAttemptController::class, 'index']);
    Route::post('/courses/{course}/final-test/attempts', [TestAttemptController::class, 'startAttempt']);
    Route::get('/test-attempts/{attempt}', [TestAttemptController::class, 'show']);
    Route::patch('/test-attempts/{attempt}', [TestAttemptController::class, 'submitAttempt']);
});

// public endpoints for course
Route::get('/courses', [CourseController::class, 'getPublishedCourses']);
Route::get('/courses/{course}', [CourseController::class, 'showPublishedCourse']);

// public endpoint for certificate
Route::get('/users/{userId}/certificates', [CertificateController::class, 'index']);
Route::get('/certificates/{certificate:certificate_code}', [CertificateController::class, 'show']);