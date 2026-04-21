<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreCourseTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/courses/{course}/restore
    // -------------------------

    public function test_admin_can_restore_a_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/restore", [], $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $course->id);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'deleted_at' => null,
        ]);
    }

    public function test_user_cannot_restore_a_course(): void
    {
        $course = Course::factory()->create();
        $course->delete();

        $response = $this->postJson("/api/courses/{$course->slug}/restore", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_restore_a_course(): void
    {
        $course = Course::factory()->create();
        $course->delete();

        $response = $this->postJson("/api/courses/{$course->slug}/restore");

        $response->assertStatus(403);
    }

    public function test_cannot_restore_non_deleted_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/restore", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
