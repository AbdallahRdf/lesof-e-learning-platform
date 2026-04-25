<?php

namespace Tests\Feature\Question;

use App\Enums\Role;
use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->create([
            'test_id' => $test->id,
            'question_text' => 'Old Text',
        ]);

        $payload = [
            'question_text' => 'New Text',
        ];

        $response = $this->patchJson("/api/questions/{$question->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.question_text', 'New Text');

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'question_text' => 'New Text',
        ]);
    }

    public function test_user_cannot_update_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->create(['test_id' => $test->id]);

        $response = $this->patchJson("/api/questions/{$question->id}", [
            'question_text' => 'New Text',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
