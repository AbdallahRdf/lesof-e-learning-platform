<?php

namespace Tests\Feature\CourseFinalTest;

use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseFinalTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateCourseFinalTestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_final_test_for_a_course(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'duration' => 60,
            'passing_score' => 85,
            'max_retries' => 2
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'duration',
                    'passing_score',
                    'max_retries'
                ],
            ])
            ->assertJsonPath('data.duration', 60)
            ->assertJsonPath('data.passing_score', 85)
            ->assertJsonPath('data.max_retries', 2);

        $this->assertDatabaseHas('course_final_tests', [
            'course_id' => $course->id,
            'duration' => 60,
            'passing_score' => 85,
            'max_retries' => 2
        ]);
    }

    public function test_cannot_create_a_final_test_for_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $payload = [
            'duration' => 60,
            'passing_score' => 85,
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_default_passing_score_is_used_if_not_provided(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'duration' => 60,
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonPath('data.passing_score', 80);

        $this->assertDatabaseHas('course_final_tests', [
            'course_id' => $course->id,
            'passing_score' => 80,
        ]);
    }

    public function test_max_retries_is_set_to_null_if_not_provided(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'duration' => 60,
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonPath('data.passing_score', 80);

        $this->assertDatabaseHas('course_final_tests', [
            'course_id' => $course->id,
            'max_retries' => null,
        ]);
    }

    public function test_max_retries_is_set_to_255_if_greater_than_255(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'duration' => 60,
            'max_retries' => 10000000
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonPath('data.passing_score', 80);

        $this->assertDatabaseHas('course_final_tests', [
            'course_id' => $course->id,
            'max_retries' => 255,
        ]);
    }

    public function test_course_cannot_have_multiple_final_tests(): void
    {
        $course = Course::factory()->create();
        CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $payload = [
            'duration' => 60,
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", $payload, $this->getAuthHeaders());

        $response->assertStatus(409);
    }

    public function test_user_cannot_create_a_final_test(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", [
            'duration' => 60,
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_create_a_final_test(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/final-test", [
            'duration' => 60,
        ]);

        $response->assertStatus(403);
    }
}
