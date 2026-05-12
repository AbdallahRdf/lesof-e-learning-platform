<?php

namespace App\Services;

use App\Jobs\LessonCompleted;
use App\Models\Lesson;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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
        $userRole = Auth::user()->role;

        $enrollmentId = $this->accessControlService->canAccessLesson($userId, $lesson, $userRole);

        if ($enrollmentId === null) {
            return;
        }

        $progressPercentage = ($lastWatchedSecond / $lesson->duration) * 100;

        if ($progressPercentage >= 90) {
            LessonCompleted::dispatch($enrollmentId, $lesson->id)->onQueue("course.lesson.completed");
        } else {
            try {
                Redis::setex("course:progress:enrollment:{$enrollmentId}:lesson:{$lesson->id}", 7200, $lastWatchedSecond);
                Redis::zadd("course:progress_sync_queue", now()->timestamp, "{$enrollmentId}:{$lesson->id}");
            } catch (Exception $e) {
                Log::emergency('REDIS DOWN: Course service will skip tracking progress for this lesson.', [
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }
}