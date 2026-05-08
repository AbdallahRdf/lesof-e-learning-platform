<?php

namespace App\Console\Commands;

use App\Models\LessonProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class SyncVideoProgress extends Command
{
    protected $signature = 'sync:video-progress';
    protected $description = 'Persists stale video progress from Redis to the database and cleans up keys.';

    public function handle()
    {
        $queueKey = "course:progress_sync_queue";
        $staleEntries = Redis::zrangebyscore($queueKey, 0, now()->subMinutes(3)->timestamp);

        if (empty($staleEntries)) {
            Log::info('No stale progress entries found.');
            return;
        }

        $upsertData = [];
        $progressKeysToDel = [];
        $queueEntriesToRem = [];

        foreach ($staleEntries as $entry) {
            // entry format: "userId:lessonId"
            [$enrollmentId, $lessonId] = explode(':', $entry);

            $progressKey = "course:progress:enrollment:{$enrollmentId}:lesson:{$lessonId}";
            $lastWatched = Redis::get($progressKey);

            if ($lastWatched !== null) {
                $upsertData[] = [
                    'enrollment_id' => $enrollmentId,
                    'lesson_id' => $lessonId,
                    'last_watched_second' => (int) $lastWatched,
                    'updated_at' => now(),
                ];
                $progressKeysToDel[] = $progressKey;
                $queueEntriesToRem[] = $entry;
            }
        }

        if (!empty($upsertData)) {
            LessonProgress::upsert(
                $upsertData,
                ['enrollment_id', 'lesson_id'],
                ['last_watched_second', 'updated_at']
            );

            Redis::pipeline(function ($pipe) use ($queueKey, $queueEntriesToRem, $progressKeysToDel) {
                $pipe->zrem($queueKey, ...$queueEntriesToRem);
                $pipe->del(...$progressKeysToDel);
            });
            Log::info("Synced " . count($upsertData) . " progress entries.");
        }
    }
}
