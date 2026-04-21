<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCourseTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/courses/{course}
    // -------------------------

    public function test_admin_can_delete_a_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertSoftDeleted('courses', [
            'id' => $course->id,
        ]);
    }

    public function test_user_cannot_delete_a_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'deleted_at' => null,
        ]);
    }

    public function test_unauthenticated_request_cannot_delete_a_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->slug}");

        $response->assertStatus(403);
    }
}
