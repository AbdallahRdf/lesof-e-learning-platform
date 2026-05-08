<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class SyncVideoProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_stale_redis_progress_to_database()
    {
        $lesson = Lesson::factory()->create();
        $enrollment = Enrollment::factory()->create();

        $queueKey = "course:progress_sync_queue";
        $progressKey = "course:progress:enrollment:{$enrollment->id}:lesson:{$lesson->id}";
        $member = "{$enrollment->id}:{$lesson->id}";

        // We set the time to 10 minutes ago and add the entry to the ZSET
        Carbon::setTestNow(now()->subMinutes(10));
        Redis::zadd($queueKey, now()->timestamp, $member);
        Redis::set($progressKey, 45); // User watched 45 seconds

        // Now it's the present, and 10-minute-old entry is "stale"
        Carbon::setTestNow();

        $this->artisan('sync:video-progress')
            ->assertExitCode(0);

        $this->assertDatabaseHas('lesson_progress', [
            'enrollment_id' => $enrollment->id,
            'lesson_id' => $lesson->id,
            'last_watched_second' => 45,
        ]);

        $this->assertNull(Redis::get($progressKey), "Progress key should be deleted.");
        $this->assertEquals(0, Redis::zcard($queueKey), "Queue should be empty.");
    }

    public function test_it_does_not_sync_fresh_entries()
    {
        // Setup a "Fresh" entry (only 1 minute old)
        $member = "1:1";
        Redis::zadd("course:progress_sync_queue", now()->subMinute()->timestamp, $member);
        Redis::set("course:progress:enrollment:1:lesson:1", 30);

        $this->artisan('sync:video-progress');

        // DB should still be empty because 1 minute < 3 minutes
        $this->assertDatabaseCount('lesson_progress', 0);
        // Redis keys should still exist
        $this->assertNotNull(Redis::get("course:progress:enrollment:1:lesson:1"));
    }
}
