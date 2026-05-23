<?php

namespace Tests\Feature\Section;

use App\Enums\ResourceType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteSectionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/courses/{course}/sections/{section}
    // -------------------------

    public function test_admin_can_delete_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/sections/{$section->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('sections', [
            'id' => $section->id,
        ]);
    }

    public function test_cannot_delete_a_section_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/sections/{$section->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_delete_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/sections/{$section->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_delete_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/sections/{$section->id}");

        $response->assertStatus(403);
    }

    public function test_cannot_delete_a_section_from_another_course(): void
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course1->id]);

        $response = $this->deleteJson("/api/courses/{$course2->slug}/sections/{$section->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_deleting_a_section_deletes_its_local_materials(): void
    {
        Storage::fake('local');

        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $file1 = UploadedFile::fake()->create('video.mp4', 1000);
        $file2 = UploadedFile::fake()->create('document.pdf', 500);

        $path1 = $file1->store('lessons/videos', 'local');
        $path2 = $file2->store('lessons/pdfs', 'local');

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

        Storage::disk('local')->assertExists($path1);
        Storage::disk('local')->assertExists($path2);

        $response = $this->deleteJson("/api/sections/{$section->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('sections', [
            'id' => $section->id,
        ]);

        Storage::disk('local')->assertMissing($path1);
        Storage::disk('local')->assertMissing($path2);
    }
}
