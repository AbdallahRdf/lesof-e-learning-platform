<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateChoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create([
            'question_id' => $question->id,
            'choice_text' => 'Old Text',
            'is_correct' => false,
        ]);

        $payload = [
            'choice_text' => 'New Text',
            'is_correct' => true,
        ];

        $response = $this->patchJson("/api/choices/{$choice->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.choice_text', 'New Text')
            ->assertJsonPath('data.is_correct', true);

        $this->assertDatabaseHas('choices', [
            'id' => $choice->id,
            'choice_text' => 'New Text',
            'is_correct' => true,
        ]);
    }

    public function test_user_cannot_update_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create(['question_id' => $question->id]);

        $response = $this->patchJson("/api/choices/{$choice->id}", [
            'choice_text' => 'New Text',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
