<?php

namespace Tests\Feature\Enrollment;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGrantEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------
    // POST /api/admin/enrollments
    // ----------------------------------------

    public function test_admin_can_grant_enrollment_to_non_enrolled_users(): void
    {
        $course = Course::factory()->premium()->create();
        $adminId = fake()->uuid();
        $targetUserId = fake()->uuid();

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => $targetUserId,
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $targetUserId)
            ->assertJsonPath('data.course_id', $course->id)
            ->assertJsonPath('data.source', EnrollmentSource::ADMIN_MANUAL->value)
            ->assertJsonPath('data.enrollment_type', EnrollmentType::FULL->value)
            ->assertJsonPath('data.source_reference_id', $adminId);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $targetUserId,
            'course_id' => $course->id,
            'source' => EnrollmentSource::ADMIN_MANUAL->value,
            'source_reference_id' => $adminId,
        ]);
    }

    public function test_admin_can_grant_enrollment_to_user_with_trial_type_enrollment(): void
    {
        $course = Course::factory()->create();
        $targetUserId = fake()->uuid();

        Enrollment::factory()->trial()->create([
            'user_id' => $targetUserId,
            'course_id' => $course->id,
        ]);

        $adminId = fake()->uuid();

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => $targetUserId,
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $targetUserId)
            ->assertJsonPath('data.course_id', $course->id)
            ->assertJsonPath('data.source', EnrollmentSource::ADMIN_MANUAL->value)
            ->assertJsonPath('data.enrollment_type', EnrollmentType::FULL->value)
            ->assertJsonPath('data.source_reference_id', $adminId);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $targetUserId,
            'course_id' => $course->id,
            'source' => EnrollmentSource::ADMIN_MANUAL->value,
            'source_reference_id' => $adminId,
        ]);
    }

    public function test_admin_cannot_grant_enrollment_to_user_with_enrollment_of_admin_manual_source(): void
    {
        $course = Course::factory()->create();
        $targetUserId = fake()->uuid();

        Enrollment::factory()->withAdminManual()->create([
            'user_id' => $targetUserId,
            'course_id' => $course->id,
        ]);

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => $targetUserId,
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(409);
    }

    public function test_admin_cannot_grant_enrollment_to_user_with_enrollment_of_payment_source(): void
    {
        $course = Course::factory()->create();
        $targetUserId = fake()->uuid();

        Enrollment::factory()->withPayment()->create([
            'user_id' => $targetUserId,
            'course_id' => $course->id,
        ]);

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => $targetUserId,
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(409);
    }

    public function test_admin_cannot_grant_enrollment_for_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => fake()->uuid(),
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(404);
    }

    public function test_admin_cannot_grant_enrollment_for_nonexistent_course(): void
    {
        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => fake()->uuid(),
                'course_id' => fake()->uuid(),
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(422);
    }

    public function test_admin_grant_validates_required_fields(): void
    {
        $response = $this->postJson(
            '/api/admin/enrollments',
            [],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['user_id', 'course_id']
                ]
            ]);
    }

    public function test_user_cannot_use_admin_grant_route(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => fake()->uuid(),
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_grant_enrollment(): void
    {
        $response = $this->postJson('/api/admin/enrollments', [
            'user_id' => fake()->uuid(),
            'course_id' => fake()->uuid(),
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_grant_enrollment_after_previous_was_revoked(): void
    {
        $course = Course::factory()->create();
        $targetUserId = fake()->uuid();

        Enrollment::factory()->terminatedByAdminRevoked()->create([
            'user_id' => $targetUserId,
            'course_id' => $course->id,
        ]);

        $response = $this->postJson(
            '/api/admin/enrollments',
            [
                'user_id' => $targetUserId,
                'course_id' => $course->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(201);

        // A new record, not a restored one
        $this->assertDatabaseCount('enrollments', 2);
    }
}
