<?php

namespace Tests\Feature\FinalTest;

use App\Enums\AttemptStatus;
use App\Enums\Role;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbandonAttemptTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // PATCH /api/test-attempts/{attempt}
    // -------------------------------------------------------

    public function test_user_can_abandon_a_final_test(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->inProgress()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('test_attempts', [
            'id' => $attempt->id,
            'status' => AttemptStatus::ABANDONED->value,
        ]);
    }

    public function test_user_cannot_abandon_a_final_test_that_is_not_in_progress(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->completed()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_user_cannot_abandon_a_final_test_that_he_does_not_own(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->inProgress()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, fake()->uuid())
        );

        $response->assertStatus(403);
    }
}
