<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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

    public function test_cannot_force_delete_non_deleted_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
