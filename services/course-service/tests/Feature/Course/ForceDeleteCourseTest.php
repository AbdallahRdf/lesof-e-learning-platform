<?php

namespace Tests\Feature\Course;

use App\Enums\ResourceType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use \Illuminate\Support\Facades\Storage;


class ForceDeleteCourseTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/courses/{course}/force
    // -------------------------

    public function test_admin_can_force_delete_a_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('courses', [
            'id' => $course->id,
        ]);
    }

    public function test_user_cannot_force_delete_a_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);

        $this->assertSoftDeleted('courses', [
            'id' => $course->id,
        ]);
    }

    public function test_unauthenticated_request_cannot_force_delete_a_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}/force");

        $response->assertStatus(403);
    }

    public function test_cannot_force_delete_non_soft_deleted_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_force_deleting_course_deletes_its_local_materials(): void
    {
        Storage::fake('s3_private');

        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $path1 = "lessons/videos/video.mp4";
        $path2 = "lessons/pdfs/document.pdf";

        Storage::disk('s3_private')->put($path1, 'dummy content');
        Storage::disk('s3_private')->put($path2, 'dummy content');

        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::VIDEO->value,
            'resource_path' => $path1,
        ]);

        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::PDF->value,
            'resource_path' => $path2,
        ]);

        // This shouldn't be deleted as it is an external link
        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_path' => 'https://youtube.com/watch?v=123',
        ]);

        Storage::disk('s3_private')->assertExists($path1);
        Storage::disk('s3_private')->assertExists($path2);

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('courses', [
            'id' => $course->id,
        ]);

        Storage::disk('s3_private')->assertMissing($path1);
        Storage::disk('s3_private')->assertMissing($path2);
    }
}
