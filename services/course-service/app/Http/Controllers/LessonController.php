<?php

namespace App\Http\Controllers;

use App\Http\Requests\GetLessonUploadUrlRequest;
use App\Http\Requests\Lesson\ReorderLessonRequest;
use App\Http\Requests\Lesson\StoreLessonRequest;
use App\Http\Requests\Lesson\UpdateLessonRequest;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\Section;
use App\Services\LessonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LessonController extends Controller
{
    public function __construct(
        public LessonService $lessonService
    ) {
    }

    public function show(Lesson $lesson)
    {
        return (new LessonResource($this->lessonService->show($lesson)))
            ->response()
            ->setStatusCode(200);
    }

    public function getLessonUploadUrl(GetLessonUploadUrlRequest $request)
    {
        Gate::authorize('getLessonUploadUrl', Lesson::class);

        return response()->json(
            $this->lessonService->getLessonUploadUrl($request->validated('extension'))
        );
    }

    public function store(StoreLessonRequest $request, Section $section)
    {
        Gate::authorize('create', Lesson::class);

        $lesson = $this->lessonService->store($section, $request->validated());

        return (new LessonResource($lesson))->response()->setStatusCode(201);
    }

    public function reorder(ReorderLessonRequest $request, Section $section)
    {
        Gate::authorize('update', Lesson::class);

        $this->lessonService->reorder($section, $request->validated());

        return LessonResource::collection(
            $section->lessons()->ordered()->get()
        );
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson)
    {
        Gate::authorize('update', $lesson);

        $this->lessonService->update($lesson, $request->validated());

        return new LessonResource($lesson);
    }

    public function destroy(Lesson $lesson)
    {
        Gate::authorize('delete', $lesson);

        $this->lessonService->delete($lesson);

        return response()->noContent();
    }
}
