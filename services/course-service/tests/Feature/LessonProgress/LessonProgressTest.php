<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class LessonProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_lesson_progress_fails_for_non_existent_lessons()
    {
        $fakeLessonId = fake()->uuid();
        $this->patchJson("/api/lessons/{$fakeLessonId}/progress", ['last_watched_second' => 90], $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(404);
    }

    public function test_update_lesson_progress_fails_for_soft_deleted_courses()
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $this->patchJson("/api/lessons/{$lesson->id}/progress", ['last_watched_second' => 90], $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(404);
    }

    public function test_update_lesson_progress_fails_for_requests_with_no_auth_headers()
    {
        $lesson = Lesson::factory()->create();

        $this->patchJson("/api/lessons/{$lesson->id}/progress", ['last_watched_second' => 90])
            ->assertStatus(403);
    }

    public function test_update_lesson_progress_fails_for_non_enrolled_users()
    {
        $lesson = Lesson::factory()->create();

        $this->patchJson("/api/lessons/{$lesson->id}/progress", ['last_watched_second' => 90], $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(403);
    }

    public function test_update_lesson_progress_requires_last_watched_second()
    {
        $lesson = Lesson::factory()->create();

        $this->patchJson("/api/lessons/{$lesson->id}/progress", [], $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(422);
    }

    public function test_update_lesson_progress_to_less_than_90_percent_writes_to_redis()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->video()->create(['section_id' => $section->id, 'duration' => 100]);

        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $course->id);

        $this->patchJson("/api/lessons/{$lesson->id}/progress", ['last_watched_second' => 40], $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(204);

        $this->assertDatabaseCount('lesson_progress', 0);

        $this->assertEquals(40, Redis::get("course:progress:enrollment:{$enrollment->id}:lesson:{$lesson->id}"));
        $this->assertNotNull(Redis::zrank("course:progress_sync_queue", "{$enrollment->id}:{$lesson->id}"));
    }

    public function test_update_lesson_progress_to_90_percent_or_more_marks_lesson_as_complete()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->video()->create(['section_id' => $section->id, 'duration' => 100]);

        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $course->id);

        $this->patchJson("/api/lessons/{$lesson->id}/progress", ['last_watched_second' => 90], $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(204);

        $this->assertDatabaseHas('lesson_progress', [
            'lesson_id' => $lesson->id,
            'enrollment_id' => $enrollment->id,
        ]);
    }
}
