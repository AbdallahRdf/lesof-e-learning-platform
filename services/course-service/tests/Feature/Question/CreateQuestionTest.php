<?php

namespace Tests\Feature\Question;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseFinalTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
            'weight' => 2,
        ];

        $response = $this->postJson("/api/final-tests/{$test->id}/questions", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'question_text',
                    'weight',
                    'order_index',
                ],
            ])
            ->assertJsonPath('data.question_text', 'What is PHP?')
            ->assertJsonPath('data.weight', 2);

        $this->assertDatabaseHas('questions', [
            'test_id' => $test->id,
            'question_text' => 'What is PHP?',
            'weight' => 2,
        ]);
    }

    public function test_cannot_create_a_question_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
            'weight' => 2,
        ];

        $response = $this->postJson("/api/final-tests/{$test->id}/questions", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_a_question(): void
    {
        $test = CourseFinalTest::factory()->create();

        $response = $this->postJson("/api/final-tests/{$test->id}/questions", [
            'question_text' => 'What is PHP?',
            'question_type' => QuestionType::SINGLE_CHOICE->value,
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_question_creation_fails_for_invalid_question_type(): void
    {
        $test = CourseFinalTest::factory()->create();

        $payload = [
            'question_text' => 'What is PHP?',
            'question_type' => 'invalid question type',
        ];

        $response = $this->postJson("/api/final-tests/{$test->id}/questions", $payload, $this->getAuthHeaders());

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
}
