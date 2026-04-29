<?php

namespace Tests\Feature\CourseFinalTest;

use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseFinalTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCourseFinalTestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->withUnlimitedRetries()->create([
            'course_id' => $course->id,
            'duration' => 60,
            'passing_score' => 70,
        ]);

        $payload = [
            'duration' => 90,
            'passing_score' => 80,
            'max_retries' => 2
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.duration', 90)
            ->assertJsonPath('data.passing_score', 80)
            ->assertJsonPath('data.max_retries', 2);

        $this->assertDatabaseHas('course_final_tests', [
            'id' => $test->id,
            'duration' => 90,
            'passing_score' => 80,
            'max_retries' => 2
        ]);
    }

    public function test_cannot_update_a_final_test_of_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $test = CourseFinalTest::factory()->create([
            'course_id' => $course->id,
            'duration' => 60,
            'passing_score' => 70,
        ]);

        $payload = [
            'duration' => 90,
            'passing_score' => 80,
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_cannot_update_final_test_of_another_course(): void
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $test = CourseFinalTest::factory()->create([
            'course_id' => $course2->id,
        ]);

        $payload = [
            'duration' => 90,
        ];

        $response = $this->patchJson("/api/courses/{$course1->slug}/final-test/{$test->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/courses/{$course->slug}/final-test", [
            'duration' => 90,
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_update_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/courses/{$course->slug}/final-test", ['duration' => 90]);

        $response->assertStatus(403);
    }

    public function test_max_retries_is_set_to_255_if_greater_than_255(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->withUnlimitedRetries()->create([
            'course_id' => $course->id,
            'duration' => 60,
            'passing_score' => 70,
        ]);

        $payload = [
            'max_retries' => 10000000
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.max_retries', 255);

        $this->assertDatabaseHas('course_final_tests', [
            'id' => $test->id,
            'max_retries' => 255
        ]);
    }
}
