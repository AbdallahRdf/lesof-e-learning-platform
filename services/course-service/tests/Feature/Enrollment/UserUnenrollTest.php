<?php

namespace Tests\Feature\Enrollment;

use App\Enums\EnrollmentTerminationReason;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserUnenrollTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------
    // DELETE /api/enrollments/{enrollment}
    // ----------------------------------------

    public function test_user_can_unenroll_from_a_course(): void
    {
        $course = Course::factory()->free()->create();
        $userId = fake()->uuid();

        $enrollment = Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson(
            "/api/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(204);

        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
            'termination_reason' => EnrollmentTerminationReason::USER_UNENROLLED->value,
        ]);
    }

    public function test_user_cannot_unenroll_another_user(): void
    {
        $course = Course::factory()->free()->create();
        $ownerUserId = fake()->uuid();
        $otherUserId = fake()->uuid();

        $enrollment = Enrollment::factory()->create([
            'user_id' => $ownerUserId,
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson(
            "/api/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::USER->value, $otherUserId)
        );

        $response->assertStatus(403);

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'deleted_at' => null,
        ]);
    }

    public function test_user_cannot_unenroll_from_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $userId = fake()->uuid();

        $enrollment = Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson(
            "/api/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(404);
    }

    public function test_unauthenticated_request_cannot_unenroll(): void
    {
        $enrollment = Enrollment::factory()->create();

        $response = $this->deleteJson("/api/enrollments/{$enrollment->id}");

        $response->assertStatus(403);
    }
}
