<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\Role;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class AttemptProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Redis::flushdb();
        parent::tearDown();
    }

    public function test_user_can_save_question_progress()
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/attempts/{$attempt->id}/progress",
            [
                'question_id' => $data['q1']->id,
                'choice_ids' => [$data['q1_correct']->id]
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(204);

        $key = "contest:attempt:{$attempt->id}:answers";
        $saved = Redis::hget($key, $data['q1']->id);

        $this->assertNotNull($saved);
        $this->assertEquals([$data['q1_correct']->id], json_decode($saved, true));
    }

    public function test_saving_progress_validates_payload()
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/attempts/{$attempt->id}/progress",
            [
                'question_id' => fake()->uuid(), // non-existent
                'choice_ids' => 'not an array'
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['question_id', 'choice_ids']
                ]
            ]);
    }

    public function test_cannot_save_progress_for_others_attempt()
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->inProgress()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/attempts/{$attempt->id}/progress",
            [
                'question_id' => $data['q1']->id,
                'choice_ids' => [$data['q1_correct']->id]
            ],
            $this->getAuthHeaders(Role::USER->value, fake()->uuid())
        );

        $response->assertStatus(403);
    }

    public function test_cannot_save_progress_for_completed_attempt()
    {
        $data = $this->createContestWithQuestions();
        $userId = fake()->uuid();

        $attempt = ContestAttempt::factory()->completed()->create([
            'contest_id' => $data['contest']->id,
            'user_id' => $userId,
        ]);

        $response = $this->postJson(
            "/api/contests/attempts/{$attempt->id}/progress",
            [
                'question_id' => $data['q1']->id,
                'choice_ids' => [$data['q1_correct']->id]
            ],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }
}
