<?php

namespace App\Http\Controllers;

use App\Http\Requests\Question\ReorderQuestionRequest;
use App\Http\Requests\Question\StoreQuestionRequest;
use App\Http\Requests\Question\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Contest;
use App\Models\Question;
use App\Services\QuestionService;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function __construct(
        public QuestionService $questionService
    ) {
    }

    public function index(Contest $contest)
    {
        Gate::authorize('view', Question::class);

        return QuestionResource::collection(
            $this->questionService->index($contest)->questions
        );
    }

    public function store(StoreQuestionRequest $request, Contest $contest)
    {
        Gate::authorize('create', Question::class);

        $question = $this->questionService->store($contest, $request->validated());

        return (new QuestionResource($question))->response()->setStatusCode(201);
    }

    public function reorder(ReorderQuestionRequest $request, Contest $contest)
    {
        Gate::authorize('update', Question::class);

        $this->questionService->reorder($contest, $request->validated());

        return QuestionResource::collection(
            $contest->questions()->ordered()->get()
        );
    }

    public function update(UpdateQuestionRequest $request, Question $question)
    {
        Gate::authorize('update', $question);

        $this->questionService->update($question, $request->validated());

        return new QuestionResource($question->fresh());
    }

    public function destroy(Question $question)
    {
        Gate::authorize('delete', $question);

        $this->questionService->delete($question);

        return response()->noContent();
    }
}
