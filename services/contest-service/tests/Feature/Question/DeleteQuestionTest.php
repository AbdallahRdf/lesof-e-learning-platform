<?php

namespace Tests\Feature\Question;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_question(): void
    {
        $contest = Contest::factory()->create();
        $question = Question::factory()->create([
            'contest_id' => $contest->id,
        ]);

        $response = $this->deleteJson("/api/contests/questions/{$question->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('questions', [
            'id' => $question->id,
        ]);
    }

    public function test_cannot_delete_a_question_if_Contest_is_soft_deleted(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $question = Question::factory()->create(['contest_id' => $contest->id]);

        $response = $this->deleteJson("/api/contests/questions/{$question->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_delete_a_question(): void
    {
        $contest = Contest::factory()->create();
        $question = Question::factory()->create(['contest_id' => $contest->id]);

        $response = $this->deleteJson("/api/contests/questions/{$question->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
