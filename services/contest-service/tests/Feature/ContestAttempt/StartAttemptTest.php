<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\AttemptStatus;
use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_start_free_contest_attempt(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'attempt' => ['id', 'attempt_type', 'score', 'status', 'started_at'],
                    'contest' => ['id', 'duration', 'max_retries', 'passing_score', 'questions'],
                ],
            ]);

        // Verify is_correct is NOT present in student view
        $questions = $response->json('data.contest.questions');
        $this->assertNotEmpty($questions);

        foreach ($questions as $question) {
            foreach ($question['choices'] as $choice) {
                $this->assertArrayNotHasKey('is_correct', $choice);
            }
        }

        $this->assertDatabaseHas('contest_attempts', [
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
            'status' => AttemptStatus::IN_PROGRESS->value,
        ]);
    }

    public function test_starting_contest_returns_existing_in_progress_attempt_if_not_expired(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.attempt.id', $attempt->id);

        $this->assertDatabaseCount('contest_attempts', 1);
    }

    public function test_starting_contest_returns_new_attempt_if_expired(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
            'started_at' => now()->subSeconds(700),
            'status' => AttemptStatus::IN_PROGRESS,
        ]);

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201);
        $this->assertNotEquals($attempt->id, $response->json('data.attempt.id'));

        $this->assertDatabaseCount('contest_attempts', 2);
        $this->assertDatabaseHas('contest_attempts', [
            'id' => $attempt->id,
            'status' => AttemptStatus::ABANDONED->value
        ]);
    }

    public function test_cannot_start_premium_contest_without_access(): void
    {
        $data = $this->createContestWithQuestions();
        $data['contest']->update(['is_premium' => true, 'has_trial' => false]);
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }

    public function test_can_start_premium_contest_with_trial(): void
    {
        $data = $this->createContestWithQuestions();
        $data['contest']->update(['is_premium' => true, 'has_trial' => true]);
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.attempt.attempt_type', 'trial');
    }

    public function test_can_start_premium_contest_with_access(): void
    {
        $data = $this->createContestWithQuestions();
        $data['contest']->update(['is_premium' => true]);
        $userId = fake()->uuid();
        
        $this->createFullAccess($userId, $data['contest']->id);

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.attempt.attempt_type', 'full');
    }

    public function test_start_fails_when_max_retries_is_reached(): void
    {
        $data = $this->createContestWithQuestions(maxRetries: 1);
        $userId = fake()->uuid();

        ContestAttempt::factory()->completed()->fullAttemptType()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/{$data['contest']->slug}/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }
}
