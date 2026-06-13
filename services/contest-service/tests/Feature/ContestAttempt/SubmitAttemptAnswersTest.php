<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\AttemptStatus;
use App\Enums\Role;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class SubmitAttemptAnswersTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Redis::flushdb();
        parent::tearDown();
    }

    private function getPayload(AttemptStatus $status): array
    {
        return [
            'status' => $status->value,
        ];
    }

    public function test_user_can_submit_answers(): void
    {
        // Q1 weight=2, Q2 weight=3. Total=5.
        // Answer Q1 correctly (2/5) and Q2 incorrectly (0/5).
        // Score = 2/5 * 100 = 40
        $data = $this->createContestWithQuestions(50);
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->fullAttemptType()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $key = "contest:attempt:{$attempt->id}:answers";
        Redis::hset($key, $data['q1']->id, json_encode([$data['q1_correct']->id]));
        Redis::hset($key, $data['q2']->id, json_encode([$data['q2_wrong']->id]));

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            $this->getPayload(AttemptStatus::COMPLETED),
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

        $this->assertEmpty(Redis::hgetall($key));
    }

    public function test_user_cannot_submit_answers_to_attempt_that_he_does_not_own(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            $this->getPayload(AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, fake()->uuid())
        );

        $response->assertStatus(403);
    }

    public function test_attempt_answers_submission_fails_for_attempts_that_are_not_in_progress(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->completed()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            $this->getPayload(AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_attempt_answers_submission_fails_for_attempts_that_expired(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
            'started_at' => now()->subSeconds(800)
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            $this->getPayload(AttemptStatus::COMPLETED),
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }


    // -------------------------------------------------------
    // Multi-Choice Evaluation Logic
    // -------------------------------------------------------

    public function test_multi_choice_question_is_marked_correct_when_all_correct_choices_are_selected(): void
    {
        $data = $this->createContestWithQuestions();
        $mcq = $this->appendMultiChoiceQuestion($data['contest']->id, 10);

        $userId = fake()->uuid();
        $attempt = ContestAttempt::factory()->fullAttemptType()->inProgress()->create([
            'user_id' => $userId,
            'contest_id' => $data['contest']->id
        ]);

        $key = "contest:attempt:{$attempt->id}:answers";
        Redis::hset($key, $mcq['question']->id, json_encode([$mcq['c1']->id, $mcq['c2']->id]));

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::COMPLETED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.status', AttemptStatus::COMPLETED->value);

        $this->assertDatabaseHas('attempt_answers', ['choice_id' => $mcq['c1']->id, 'is_correct' => true]);
        $this->assertDatabaseHas('attempt_answers', ['choice_id' => $mcq['c2']->id, 'is_correct' => true]);
    }

    public function test_multi_choice_question_is_marked_incorrect_if_only_partially_selected(): void
    {
        $data = $this->createContestWithQuestions();
        $mcq = $this->appendMultiChoiceQuestion($data['contest']->id, 10);

        $userId = fake()->uuid();
        $attempt = ContestAttempt::factory()->fullAttemptType()->inProgress()->create([
            'user_id' => $userId,
            'contest_id' => $data['contest']->id
        ]);

        $key = "contest:attempt:{$attempt->id}:answers";
        Redis::hset($key, $mcq['question']->id, json_encode([$mcq['c1']->id]));

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::COMPLETED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 0); // Partial credit fails the entire question

        $this->assertDatabaseHas('attempt_answers', [
            'choice_id' => $mcq['c1']->id,
            'is_correct' => true
        ]);
    }

    public function test_multi_choice_question_is_marked_incorrect_if_user_mixes_correct_and_wrong_choices(): void
    {
        $data = $this->createContestWithQuestions();
        $mcq = $this->appendMultiChoiceQuestion($data['contest']->id, 10);

        $userId = fake()->uuid();
        $attempt = ContestAttempt::factory()->fullAttemptType()->inProgress()->create([
            'user_id' => $userId,
            'contest_id' => $data['contest']->id
        ]);

        $key = "contest:attempt:{$attempt->id}:answers";
        Redis::hset($key, $mcq['question']->id, json_encode([$mcq['c1']->id, $mcq['c2']->id, $mcq['w1']->id]));

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::COMPLETED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.score', 0); // Invalidates the question
    }

    public function test_submission_filters_out_non_existent_choice_ids_without_crashing_database(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->fullAttemptType()->inProgress()->create([
            'user_id' => $userId,
            'contest_id' => $data['contest']->id
        ]);

        $fakeChoiceId = fake()->uuid();

        $key = "contest:attempt:{$attempt->id}:answers";
        Redis::hset($key, $data['q1']->id, json_encode([$fakeChoiceId]));

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::COMPLETED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $this->assertNotEquals(500, $response->getStatusCode());

        $this->assertDatabaseMissing('attempt_answers', [
            'choice_id' => $fakeChoiceId
        ]);
    }
}
