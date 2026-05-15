<?php

namespace Tests\Feature\Question;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateQuestionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/contests/{contest}/questions
    // -------------------------

    public function test_admin_can_create_a_contest_question(): void
    {
        $contest = Contest::factory()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
            'is_trial_available' => true,
            'weight' => 2,
        ];

        $response = $this->postJson("/api/contests/{$contest->slug}/questions", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'question_text',
                    'weight',
                    'is_trial_available',
                    'order_index',
                ],
            ])
            ->assertJsonPath('data.question_text', 'What is PHP?')
            ->assertJsonPath('data.weight', 2);

        $this->assertDatabaseHas('questions', [
            'contest_id' => $contest->id,
            'question_text' => 'What is PHP?',
            'weight' => 2,
            'is_trial_available' => true
        ]);
    }

    public function test_cannot_create_a_question_if_contest_is_soft_deleted(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
            'is_trial_available' => true,
            'weight' => 2,
        ];

        $response = $this->postJson("/api/contests/{$contest->slug}/questions", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_a_contest_question(): void
    {
        $contest = Contest::factory()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
            'is_trial_available' => true,
            'weight' => 2,
        ];

        $response = $this->postJson("/api/contests/{$contest->slug}/questions", $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_question_creation_fails_for_invalid_question_type(): void
    {
        $contest = Contest::factory()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => 'invalid question type',
        ];

        $response = $this->postJson("/api/contests/{$contest->slug}/questions", $payload, $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                    'details' => ['question_type'],
                ],
            ]);
    }
}
