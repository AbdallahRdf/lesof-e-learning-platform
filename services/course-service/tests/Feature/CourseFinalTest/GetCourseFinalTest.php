<?php

namespace Tests\Feature\CourseFinalTest;

use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetCourseFinalTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // GET /api/courses/{course}/final-test (Admin)
    // -------------------------------------------------------

    public function test_admin_can_view_full_test_state_with_answers(): void
    {
        $course = Course::factory()->free()->create();

        $test = CourseFinalTest::factory()->create([
            'course_id' => $course->id,
        ]);

        // Question 1
        $q1 = Question::factory()->create([
            'test_id' => $test->id,
        ]);
        Choice::factory(2)->create([
            'question_id' => $q1->id,
        ]);

        // Question 2
        $q2 = Question::factory()->create([
            'test_id' => $test->id,
        ]);
        Choice::factory(2)->create([
            'question_id' => $q2->id,
        ]);

        $response = $this->getJson(
            "/api/courses/{$course->slug}/final-test",
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $test->id);

        // Verify is_correct is present in choices
        $questions = $response->json('data.questions');
        $this->assertNotEmpty($questions);

        $firstChoices = $questions[0]['choices'];
        $this->assertArrayHasKey('is_correct', $firstChoices[0]);
    }

    public function test_user_cannot_view_full_test_state_with_answers(): void
    {
        $course = Course::factory()->free()->create();

        $response = $this->getJson(
            "/api/courses/{$course->slug}/final-test",
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_view_full_test_state_with_answers(): void
    {
        $course = Course::factory()->free()->create();

        $response = $this->getJson(
            "/api/courses/{$course->slug}/final-test",
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_admin_cannot_view_full_test_state_with_answers_for_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $response = $this->getJson(
            "/api/courses/{$course->slug}/final-test",
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }
}
