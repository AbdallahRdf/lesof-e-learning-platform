<?php

namespace Tests\Feature\Choice;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderChoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reorder_choices(): void
    {
        $question = Question::factory()->create();
        $c1 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 1]);
        $c2 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 2]);
        $c3 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 3]);

        $payload = [
            'ids' => [
                $c3->id,
                $c1->id,
                $c2->id,
            ],
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}/choices/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('choices', ['id' => $c3->id, 'order_index' => 1]);
        $this->assertDatabaseHas('choices', ['id' => $c1->id, 'order_index' => 2]);
        $this->assertDatabaseHas('choices', ['id' => $c2->id, 'order_index' => 3]);
    }

    public function test_user_cannot_reorder_choices(): void
    {
        $question = Question::factory()->create();
        $c1 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 1]);

        $payload = [
            'ids' => [$c1->id],
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}/choices/reorder", $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_cannot_reorder_choices_for_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $courseFinalTest = CourseFinalTest::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->create(['test_id' => $courseFinalTest->id]);

        $c1 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 1]);
        $c2 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 2]);
        $c3 = Choice::factory()->create(['question_id' => $question->id, 'order_index' => 3]);

        $payload = [
            'ids' => [
                $c3->id,
                $c1->id,
                $c2->id,
            ],
        ];

        $response = $this->patchJson("/api/final-tests/questions/{$question->id}/choices/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
