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

class DeleteLessonTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/sections/{section}/lessons/{lesson}
    // -------------------------

    public function test_admin_can_delete_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->deleteJson("/api/lessons/{$lesson->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('lessons', [
            'id' => $lesson->id,
        ]);

        $this->assertEquals(0, $course->fresh()->duration);
    }

    public function test_cannot_delete_a_lesson_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->deleteJson("/api/lessons/{$lesson->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_deleting_a_lesson_deletes_its_local_materials(): void
    {
        Storage::fake('s3_private');

        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $path = "lessons/videos/video.mp4";
        Storage::disk('s3_private')->put($path, 'dummy content');

        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::VIDEO->value,
            'resource_path' => $path,
        ]);

        Storage::disk('s3_private')->assertExists($path);

        $response = $this->deleteJson("/api/lessons/{$lesson->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('lessons', [
            'id' => $lesson->id,
        ]);

        Storage::disk('s3_private')->assertMissing($path);
    }

    public function test_user_cannot_delete_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->deleteJson("/api/lessons/{$lesson->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_delete_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->deleteJson("/api/lessons/{$lesson->id}", []);

        $response->assertStatus(403);
    }

    public function test_cannot_delete_a_lesson_from_another_section(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section1->id]);

        $response = $this->deleteJson("/api/sections/{$section2->id}/lessons/{$lesson->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
