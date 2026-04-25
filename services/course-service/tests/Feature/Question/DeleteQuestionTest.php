<?php

namespace Tests\Feature\Question;

use App\Enums\Role;
use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->create([
            'test_id' => $test->id,
        ]);

        $response = $this->deleteJson("/api/questions/{$question->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('questions', [
            'id' => $question->id,
        ]);
    }

    public function test_user_cannot_delete_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->create(['test_id' => $test->id]);

        $response = $this->deleteJson("/api/questions/{$question->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
