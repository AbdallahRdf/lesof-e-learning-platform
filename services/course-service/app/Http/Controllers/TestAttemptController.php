<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Http\Requests\TestAttempt\SubmitAttemptRequest;
use App\Http\Resources\StudentFinalTestResource;
use App\Http\Resources\TestAttemptResource;
use App\Models\Course;
use App\Models\TestAttempt;
use App\Services\TestAttemptService;
use Illuminate\Support\Facades\Gate;

class TestAttemptController extends Controller
{
    public function __construct(
        private TestAttemptService $testAttemptService
    ) {
    }

    /**
     *  start a test attempt.
     */
    public function startAttempt(Course $course)
    {
        $result = $this->testAttemptService->startAttempt($course, auth()->id());

        return response()->json([
            'data' => [
                'attempt' => (new TestAttemptResource($result['attempt']))->resolve(),
                'test' => (new StudentFinalTestResource($result['test']))->resolve(),
            ],
        ], 201);
    }

    /**
     *  submit answers for an attempt.
     */
    public function submitAttempt(SubmitAttemptRequest $request, TestAttempt $attempt)
    {
        Gate::authorize('submit', $attempt);

        $validated = $request->validated();
        $status = AttemptStatus::from($validated['status']);

        $attempt = $this->testAttemptService->submitAttempt(
            $attempt,
            $status,
            $validated['answers'] ?? []
        );

        return new TestAttemptResource($attempt);
    }

    /**
     * Get user attempts for a course final test
     */
    public function index(Course $course)
    {
        $perPage = request()->query('per_page', 15);
        $attempts = $this->testAttemptService->getUserAttempts($course, auth()->id(), $perPage);

        return TestAttemptResource::collection($attempts);
    }

    /**
     * Get specific attempt details with answers
     */
    public function show(TestAttempt $attempt)
    {
        Gate::authorize('view', $attempt);

        $attempt = $this->testAttemptService->getAttemptDetails($attempt);

        return new TestAttemptResource($attempt);
    }
}
