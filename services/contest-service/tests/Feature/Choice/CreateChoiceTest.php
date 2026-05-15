<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Contest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateChoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_choice(): void
    {
        $question = Question::factory()->create();

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ];

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'choice_text',
                    'is_correct',
                    'order_index',
                ],
            ])
            ->assertJsonPath('data.choice_text', 'It is a programming language.')
            ->assertJsonPath('data.is_correct', true);

        $this->assertDatabaseHas('choices', [
            'question_id' => $question->id,
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ]);
    }

    public function test_user_cannot_create_a_choice(): void
    {
        $question = Question::factory()->create();

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_cannot_create_a_choice_for_a_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $question = Question::factory()->create(['contest_id' => $contest->id]);

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ];

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_creating_correct_choice_for_single_choice_question_toggles_previous_correct_choices(): void
    {
        $question = Question::factory()->singleChoice()->create();
        $previousChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ];

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(201);

        $this->assertDatabaseHas('choices', [
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $this->assertDatabaseHas('choices', [
            'id' => $previousChoice->id,
            'is_correct' => false,
        ]);
    }

    public function test_creating_correct_choice_for_multiple_choice_question_does_not_affect_other_choices(): void
    {
        $question = Question::factory()->multipleChoice()->create();
        $previousCorrectChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ];

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(201);

        $this->assertDatabaseHas('choices', [
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $this->assertDatabaseHas('choices', [
            'id' => $previousCorrectChoice->id,
            'is_correct' => true,
        ]);
    }

    public function test_creating_incorrect_choice_for_multiple_choice_question_does_not_affect_other_choices(): void
    {
        $question = Question::factory()->multipleChoice()->create();
        $previousCorrectChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => false,
        ];

        $response = $this->postJson("/api/contests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(201);

        $this->assertDatabaseHas('choices', [
            'question_id' => $question->id,
            'is_correct' => false,
        ]);

        $this->assertDatabaseHas('choices', [
            'id' => $previousCorrectChoice->id,
            'is_correct' => true,
        ]);
    }
}
