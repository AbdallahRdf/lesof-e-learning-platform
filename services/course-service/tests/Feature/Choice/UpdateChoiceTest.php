<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
use App\Models\CourseFinalTest;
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

        $response = $this->patchJson("/api/final-tests/choices/{$choice->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.choice_text', 'New Text')
            ->assertJsonPath('data.is_correct', true);

        $this->assertDatabaseHas('choices', [
            'id' => $choice->id,
            'choice_text' => 'New Text',
            'is_correct' => true,
        ]);
    }

    public function test_admin_cannot_update_a_choice_for_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $courseFinalTest = CourseFinalTest::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->create(['test_id' => $courseFinalTest->id]);

        $choice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => false,
        ]);

        $payload = [
            'is_correct' => true,
        ];

        $response = $this->patchJson("/api/final-tests/choices/{$choice->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_choice(): void
    {
        $question = Question::factory()->create();
        $choice = Choice::factory()->create(['question_id' => $question->id]);

        $response = $this->patchJson("/api/final-tests/choices/{$choice->id}", [
            'choice_text' => 'New Text',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_making_a_choice_correct_in_single_choice_question_toggles_previous_correct_choices(): void
    {
        $question = Question::factory()->create();
        $previousCorrectChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);
        $targetChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => false,
        ]);

        $payload = [
            'is_correct' => true,
        ];

        $response = $this->patchJson("/api/final-tests/choices/{$targetChoice->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('choices', [
            'id' => $targetChoice->id,
            'is_correct' => true,
        ]);

        $this->assertDatabaseHas('choices', [
            'id' => $previousCorrectChoice->id,
            'is_correct' => false,
        ]);
    }

    public function test_making_a_choice_correct_in_multiple_choice_question_does_not_affect_other_choices(): void
    {
        $question = Question::factory()->multipleChoice()->create();
        $previousCorrectChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $targetChoice = Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => false,
        ]);

        $payload = [
            'is_correct' => true,
        ];

        $response = $this->patchJson("/api/final-tests/choices/{$targetChoice->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('choices', [
            'id' => $targetChoice->id,
            'is_correct' => true,
        ]);

        $this->assertDatabaseHas('choices', [
            'id' => $previousCorrectChoice->id,
            'is_correct' => true,
        ]);
    }
}
