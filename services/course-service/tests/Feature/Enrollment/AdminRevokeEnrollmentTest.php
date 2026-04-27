<?php

namespace Tests\Feature\Enrollment;

use App\Enums\EnrollmentTerminationReason;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRevokeEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------
    // DELETE /api/admin/enrollments/{enrollment}
    // ----------------------------------------

    public function test_admin_can_revoke_enrollment(): void
    {
        $course = Course::factory()->create();
        $adminId = fake()->uuid();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson(
            "/api/admin/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        $response->assertStatus(204);

        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
            'termination_reason' => EnrollmentTerminationReason::ADMIN_REVOKED->value,
            'revoked_by' => $adminId,
        ]);
    }

    public function test_user_cannot_use_admin_revoke_route(): void
    {
        $enrollment = Enrollment::factory()->create();

        $response = $this->deleteJson(
            "/api/admin/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'deleted_at' => null,
        ]);
    }

    public function test_admin_cannot_revoke_enrollment_of_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson(
            "/api/admin/enrollments/{$enrollment->id}",
            [],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(404);
    }

    public function test_unauthenticated_request_cannot_revoke_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create();

        $response = $this->deleteJson("/api/admin/enrollments/{$enrollment->id}");

        $response->assertStatus(403);
    }
}
