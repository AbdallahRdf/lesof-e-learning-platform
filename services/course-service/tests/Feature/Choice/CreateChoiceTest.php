<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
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

        $response = $this->postJson("/api/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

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

        $response = $this->postJson("/api/questions/{$question->id}/choices", [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
