<?php

namespace App\Services;

use App\Jobs\LessonCompleted;
use App\Models\Lesson;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

class LessonProgressService
{
    public function __construct(
        public AccessControlService $accessControlService
    ) {
    }

    public function updateProgress(Lesson $lesson, string $lastWatchedSecond)
    {
        $userId = Auth::user()->id;

        $enrollmentId = $this->accessControlService->canAccessLesson($userId, $lesson);

        $progressPercentage = ($lastWatchedSecond / $lesson->duration) * 100;

        if ($progressPercentage >= 90) {
            LessonCompleted::dispatch($enrollmentId, $lesson->id)->onQueue("course.lesson.completed");
        } else {
            Redis::setex("course:progress:enrollment:{$enrollmentId}:lesson:{$lesson->id}", 7200, $lastWatchedSecond);
            Redis::zadd("course:progress_sync_queue", now()->timestamp, "{$enrollmentId}:{$lesson->id}");
        }
    }
}