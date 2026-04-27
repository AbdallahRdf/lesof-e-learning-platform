<?php

namespace Tests\Feature\Enrollment;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEnrollTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------
    // POST /api/courses/{course}/enrollments
    // ----------------------------------------

    public function test_user_can_enroll_in_a_free_course(): void
    {
        $course = Course::factory()->free()->create();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $userId)
            ->assertJsonPath('data.course_id', $course->id)
            ->assertJsonPath('data.source', EnrollmentSource::FREE_TIER->value)
            ->assertJsonPath('data.enrollment_type', EnrollmentType::FULL->value);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $userId,
            'course_id' => $course->id,
            'source' => EnrollmentSource::FREE_TIER->value,
            'enrollment_type' => EnrollmentType::FULL->value,
        ]);
    }

    public function test_user_can_enroll_in_premium_course_with_trial(): void
    {
        $course = Course::factory()->premium()->withTrial()->create();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.source', EnrollmentSource::TRIAL_TIER->value)
            ->assertJsonPath('data.enrollment_type', EnrollmentType::TRIAL->value);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $userId,
            'course_id' => $course->id,
            'source' => EnrollmentSource::TRIAL_TIER->value,
            'enrollment_type' => EnrollmentType::TRIAL->value,
        ]);
    }

    public function test_user_cannot_enroll_in_premium_course_without_trial(): void
    {
        $course = Course::factory()->premium()->create(['has_trial' => false]);
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);

        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);
    }

    public function test_user_cannot_enroll_in_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_enroll_twice_in_same_course(): void
    {
        $course = Course::factory()->free()->create();
        $userId = fake()->uuid();

        Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_user_can_enroll_after_previous_enrollment_was_soft_deleted(): void
    {
        $course = Course::factory()->free()->create();
        $userId = fake()->uuid();

        // Previous enrollment was terminated
        Enrollment::factory()->terminatedByUserUnenrolled()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);

        $response = $this->postJson(
            "/api/courses/{$course->slug}/enrollments",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        // A new enrollment record should be created (not a restored one)
        $response->assertStatus(201);

        $this->assertDatabaseCount('enrollments', 2);
    }

    public function test_unauthenticated_request_cannot_enroll(): void
    {
        $course = Course::factory()->free()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/enrollments");

        $response->assertStatus(403);
    }
}
