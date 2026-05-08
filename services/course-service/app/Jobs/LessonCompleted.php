<?php

namespace App\Jobs;

use App\Models\LessonProgress;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class LessonCompleted implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;
    public int $backoff = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $enrollmentId,
        public string $lessonId
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        LessonProgress::updateOrCreate(
            [
                'enrollment_id' => $this->enrollmentId,
                'lesson_id' => $this->lessonId,
            ],
            [
                'completed_at' => now(),
            ]
        );
    }
}
