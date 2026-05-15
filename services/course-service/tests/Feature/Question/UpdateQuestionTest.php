<?php

namespace Tests\Feature\Question;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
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

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.question_text', 'New Text');

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'question_text' => 'New Text',
        ]);
    }

    public function test_cannot_update_a_question_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->create([
            'test_id' => $test->id,
            'question_text' => 'Old Text',
        ]);

        $payload = [
            'question_text' => 'New Text',
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->create(['test_id' => $test->id]);

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}", [
            'question_text' => 'New Text',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_downgrading_a_question_type_to_single_choice_fails_when_it_has_multiple_correct_choices(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->multipleChoice()->create([
            'test_id' => $test->id,
            'question_text' => 'question text',
        ]);

        Choice::factory(2)->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $payload = [
            'question_type' => QuestionType::SINGLE_CHOICE->value,
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                    'details' => ['question_type'],
                ],
            ]);
    }

    public function test_downgrading_a_question_type_to_single_choice_successful_when_it_has_only_one_correct_choice(): void
    {
        $test = CourseFinalTest::factory()->create();
        $question = Question::factory()->multipleChoice()->create([
            'test_id' => $test->id,
            'question_text' => 'question text',
        ]);

        Choice::factory()->create([
            'question_id' => $question->id,
            'is_correct' => true,
        ]);

        $payload = [
            'question_type' => QuestionType::SINGLE_CHOICE->value,
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
