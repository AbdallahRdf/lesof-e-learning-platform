<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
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

        $response = $this->deleteJson("/api/choices/{$choice->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('choices', [
            'id' => $choice->id,
        ]);
    }

    public function test_user_cannot_delete_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create(['question_id' => $question->id]);

        $response = $this->deleteJson("/api/choices/{$choice->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
