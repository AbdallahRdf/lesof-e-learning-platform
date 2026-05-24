<?php

namespace Tests\Feature\Lesson;

use App\Enums\ResourceType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateLessonTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/sections/{section}/lessons/{lesson}
    // -------------------------

    public function test_admin_can_update_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'title' => 'Old Title',
        ]);

        $payload = [
            'title' => 'Updated Title',
            'duration' => 1000
        ];

        $response = $this->patchJson("/api/lessons/{$lesson->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Title')
            ->assertJsonPath('data.duration', 1000);

        $this->assertDatabaseHas('lessons', [
            'id' => $lesson->id,
            'title' => 'Updated Title',
        ]);

        $this->assertEquals(1000, $course->fresh()->duration);
    }

    public function test_cannot_update_a_lesson_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'title' => 'Old Title',
        ]);

        $payload = [
            'title' => 'Updated Title',
            'duration' => 1000
        ];

        $response = $this->patchJson("/api/lessons/{$lesson->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_admin_can_update_a_lesson_and_replace_its_file(): void
    {
        Storage::fake('s3_private');

        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $oldPath = "lessons/videos/old_video.mp4";

        Storage::disk('s3_private')->put($oldPath, 'dummy content');

        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::VIDEO->value,
            'resource_path' => $oldPath,
        ]);

        Storage::disk('s3_private')->assertExists($oldPath);

        $newPath = "lessons/videos/new_video.mp4";

        Storage::disk('s3_private')->put($newPath, 'dummy content');

        $payload = [
            'resource_path' => $newPath,
        ];

        $response = $this->patchJson("/api/lessons/{$lesson->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        Storage::disk('s3_private')->assertMissing($oldPath);

        $this->assertDatabaseHas('lessons', [
            'id' => $lesson->id,
            'resource_path' => $newPath,
        ]);
    }

    public function test_user_cannot_update_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->patchJson("/api/lessons/{$lesson->id}", [
            'title' => 'Updated Title',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_update_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->patchJson("/api/lessons/{$lesson->id}", [
            'title' => 'Updated Title',
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_update_a_lesson_from_another_section(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);

        $lesson = Lesson::factory()->create(['section_id' => $section1->id]);

        $response = $this->patchJson("/api/sections/{$section2->id}/lessons/{$lesson->id}", [
            'title' => 'Updated Title',
        ], $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
