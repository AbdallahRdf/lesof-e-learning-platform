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
use \Illuminate\Http\UploadedFile;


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
        Storage::fake('local');

        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $file1 = UploadedFile::fake()->create('video.mp4', 1000);
        $file2 = UploadedFile::fake()->create('document.pdf', 500);

        $path1 = $file1->store('lessons/videos', 'local');
        $path2 = $file2->store('lessons/pdfs', 'local');

        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::VIDEO->value,
            'resource_url' => $path1,
        ]);

        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::PDF->value,
            'resource_url' => $path2,
        ]);

        // This shouldn't be deleted as it is an external link
        Lesson::factory()->create([
            'section_id' => $section->id,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_url' => 'https://youtube.com/watch?v=123',
        ]);

        Storage::disk('local')->assertExists($path1);
        Storage::disk('local')->assertExists($path2);

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('courses', [
            'id' => $course->id,
        ]);

        Storage::disk('local')->assertMissing($path1);
        Storage::disk('local')->assertMissing($path2);
    }
}
