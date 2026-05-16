<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\AttemptStatus;
use App\Enums\Role;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbandonAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_abandon_a_contest_attempt(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('contest_attempts', [
            'id' => $attempt->id,
            'status' => AttemptStatus::ABANDONED->value,
        ]);
    }

    public function test_user_cannot_abandon_an_attempt_that_is_not_in_progress(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->completed()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(409);
    }

    public function test_user_cannot_abandon_an_attempt_that_he_does_not_own(): void
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->patchJson(
            "/api/contests/attempts/{$attempt->id}",
            [
                'status' => AttemptStatus::ABANDONED->value,
            ],
            $this->getAuthHeaders(Role::USER->value, fake()->uuid())
        );

        $response->assertStatus(403);
    }
}
