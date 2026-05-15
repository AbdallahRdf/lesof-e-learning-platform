<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Contest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteChoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create([
            'question_id' => $question->id,
        ]);

        $response = $this->deleteJson("/api/contests/choices/{$choice->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('choices', [
            'id' => $choice->id,
        ]);
    }

    public function test_user_cannot_delete_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create(['question_id' => $question->id]);

        $response = $this->deleteJson("/api/contests/choices/{$choice->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_cannot_delete_a_choice_for_a_soft_deleted_course(): void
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
}
