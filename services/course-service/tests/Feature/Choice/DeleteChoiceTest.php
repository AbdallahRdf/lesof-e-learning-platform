<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
use App\Models\CourseFinalTest;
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

        $response = $this->deleteJson("/api/final-tests/choices/{$choice->id}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('choices', [
            'id' => $choice->id,
        ]);
    }

    public function test_user_cannot_delete_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create(['question_id' => $question->id]);

        $response = $this->deleteJson("/api/final-tests/choices/{$choice->id}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_cannot_delete_a_choice_for_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $courseFinalTest = CourseFinalTest::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->create(['test_id' => $courseFinalTest->id]);

        $payload = [
            'choice_text' => 'It is a programming language.',
            'is_correct' => true,
        ];

        $response = $this->postJson("/api/final-tests/questions/{$question->id}/choices", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
