<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Http\Requests\ContestAttempt\SaveQuestionProgressRequest;
use App\Http\Requests\ContestAttempt\SubmitAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\StudentContestResource;
use App\Models\Contest;
use App\Models\ContestAttempt;
use App\Services\ContestAttemptService;
use Illuminate\Support\Facades\Gate;

class ContestAttemptController extends Controller
{
    public function __construct(
        private ContestAttemptService $attemptService
    ) {
    }

    public function startAttempt(Contest $contest)
    {
        $result = $this->attemptService->startAttempt($contest, auth()->id());

        return response()->json([
            'data' => [
                'attempt' => (new AttemptResource($result['attempt']))->resolve(),
                'contest' => (new StudentContestResource($result['contest']))->resolve(),
            ],
        ], 201);
    }

    public function submitAttempt(SubmitAttemptRequest $request, ContestAttempt $attempt)
    {
        Gate::authorize('submit', $attempt);

        $validated = $request->validated();
        $status = AttemptStatus::from($validated['status']);

        $attempt = $this->attemptService->submitAttempt(
            $attempt,
            $status
        );

        return new AttemptResource($attempt);
    }

    public function saveQuestion(SaveQuestionProgressRequest $request, ContestAttempt $attempt)
    {
        Gate::authorize('update', $attempt);

        if ($attempt->status !== AttemptStatus::IN_PROGRESS) {
            abort(403, 'You can only save progress for attempts that are in progress.');
        }

        $validated = $request->validated();

        $this->attemptService->saveQuestionProgress(
            $attempt,
            $validated['question_id'],
            $validated['choice_ids']
        );

        return response()->noContent();
    }

    public function index(Contest $contest)
    {
        $perPage = request()->query('per_page', 15);
        $attempts = $this->attemptService->getUserAttempts($contest, auth()->id(), $perPage);

        return AttemptResource::collection($attempts);
    }

    public function show(ContestAttempt $attempt)
    {
        Gate::authorize('view', $attempt);

        $attempt = $this->attemptService->getAttemptDetails($attempt);

        return new AttemptResource($attempt);
    }
}
