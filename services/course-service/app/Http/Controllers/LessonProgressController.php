<?php

namespace App\Http\Controllers;

use App\Http\Requests\Lesson\UpdateLessonProgressRequest;
use App\Models\Lesson;
use App\Services\LessonProgressService;
use Illuminate\Http\Request;

class LessonProgressController extends Controller
{
    public function __construct(
        public LessonProgressService $lessonProgressService
    ) {
    }

    public function update(UpdateLessonProgressRequest $request, Lesson $lesson)
    {
        $this->lessonProgressService->updateProgress($lesson, $request->validated("last_watched_second"));
        return response()->noContent();
    }
}
