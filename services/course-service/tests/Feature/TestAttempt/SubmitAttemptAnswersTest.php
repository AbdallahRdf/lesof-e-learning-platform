<?php

namespace Tests\Feature\FinalTest;

use App\Enums\AttemptStatus;
use App\Enums\Role;
use App\Jobs\CourseFinalTestPassed;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SubmitAttemptAnswersTest extends TestCase
{
    use RefreshDatabase;

    private function getPayload(array $data, AttemptStatus $status): array
    {
        return [
            'status' => $status->value,
            'answers' => [
                ['question_id' => $data['q1']->id, 'choice_id' => $data['q1_correct']->id],
                ['question_id' => $data['q2']->id, 'choice_id' => $data['q2_wrong']->id],
            ],
        ];
    }

    // -------------------------------------------------------
    // PATCH /api/test-attempts/{attempt}
    // -------------------------------------------------------

    public function test_user_cannot_submit_answers_to_attempt_that_he_does_not_own(): void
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
            $this->getPayload($data, AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, fake()->uuid())
        );

        $response->assertStatus(403);
    }

    public function test_attempt_answers_submission_fails_for_attempts_that_are_not_in_progress(): void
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
            $this->getPayload($data, AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_attempt_answers_submission_fails_for_attempts_that_expired(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->inProgress()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id,
            'started_at' => now()->subSeconds(800)
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            $this->getPayload($data, AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_user_can_submit_no_answers(): void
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
                'status' => AttemptStatus::COMPLETED->value,
                'answers' => [],
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 0)
            ->assertJsonPath('data.status', AttemptStatus::COMPLETED->value);

        $this->assertDatabaseCount('attempt_answers', 0);
    }

    public function test_score_calculation_is_correct_on_submission(): void
    {
        // Q1 weight=2, Q2 weight=3. Total=5.
        // Answer Q1 correctly (2/5) and Q2 incorrectly (0/5).
        // Score = 2/5 * 100 = 40
        $data = $this->createCourseWithTest(50);
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->inProgress()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            $this->getPayload($data, AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 40)
            ->assertJsonPath('data.status', AttemptStatus::COMPLETED->value);

        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $data['q1']->id,
            'is_correct' => true,
        ]);
        $this->assertDatabaseHas('attempt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $data['q2']->id,
            'is_correct' => false,
        ]);
    }

    public function test_attempt_answers_submission_dispatches_CourseFinalTestPassed_event_if_(): void
    {
        Queue::fake();

        // Q1 weight=2, Q2 weight=3. Total=5.
        // Answer Q1 correctly (2/5) and Q2 incorrectly (0/5).
        // Score = 2/5 * 100 = 40
        $data = $this->createCourseWithTest(35);
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);

        $attempt = TestAttempt::factory()->inProgress()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id
        ]);

        $response = $this->patchJson(
            "/api/test-attempts/{$attempt->id}",
            $this->getPayload($data, AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 40)
            ->assertJsonPath('data.status', AttemptStatus::COMPLETED->value);

        Queue::assertPushed(CourseFinalTestPassed::class);
    }
}
