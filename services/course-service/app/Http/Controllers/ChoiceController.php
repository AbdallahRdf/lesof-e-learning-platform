<?php

namespace App\Http\Controllers;

use App\Http\Requests\Choice\ReorderChoiceRequest;
use App\Http\Requests\Choice\StoreChoiceRequest;
use App\Http\Requests\Choice\UpdateChoiceRequest;
use App\Http\Resources\ChoiceResource;
use App\Models\Question;
use App\Models\Choice;
use App\Services\ChoiceService;
use Illuminate\Support\Facades\Gate;

class ChoiceController extends Controller
{
    public function __construct(
        public ChoiceService $choiceService
    ) {
    }

    public function store(StoreChoiceRequest $request, Question $question)
    {
        Gate::authorize('create', Choice::class);

        $choice = $this->choiceService->store($question, $request->validated());

        return (new ChoiceResource($choice))->response()->setStatusCode(201);
    }

    public function reorder(ReorderChoiceRequest $request, Question $question)
    {
        Gate::authorize('update', Choice::class);

        $this->choiceService->reorder($question, $request->validated());

        return ChoiceResource::collection(
            $question->choices()->ordered()->get()
        );
    }

    public function update(UpdateChoiceRequest $request, Choice $choice)
    {
        Gate::authorize('update', $choice);

        $this->choiceService->update($choice, $request->validated());

        return new ChoiceResource($choice->fresh());
    }

    public function destroy(Choice $choice)
    {
        Gate::authorize('delete', $choice);

        $this->choiceService->delete($choice);

        return response()->noContent();
    }
}
