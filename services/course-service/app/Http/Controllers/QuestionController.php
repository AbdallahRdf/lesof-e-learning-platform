<?php

namespace App\Http\Controllers;

use App\Http\Requests\Question\ReorderQuestionRequest;
use App\Http\Requests\Question\StoreQuestionRequest;
use App\Http\Requests\Question\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\CourseFinalTest;
use App\Models\Question;
use App\Services\QuestionService;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function __construct(
        public QuestionService $questionService
    ) {
    }

    public function store(StoreQuestionRequest $request, CourseFinalTest $test)
    {
        Gate::authorize('create', Question::class);

        $question = $this->questionService->store($test, $request->validated());

        return (new QuestionResource($question))->response()->setStatusCode(201);
    }

    public function reorder(ReorderQuestionRequest $request, CourseFinalTest $test)
    {
        Gate::authorize('update', Question::class);

        $this->questionService->reorder($test, $request->validated());

        return QuestionResource::collection(
            $test->questions()->ordered()->get()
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
