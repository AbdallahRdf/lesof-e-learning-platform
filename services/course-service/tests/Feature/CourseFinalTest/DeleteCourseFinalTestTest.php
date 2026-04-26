<?php

namespace Tests\Feature\CourseFinalTest;

use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseFinalTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCourseFinalTestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->create([
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson("/api/courses/{$course->slug}/final-test", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('course_final_tests', [
            'id' => $test->id,
        ]);
    }

    public function test_cannot_delete_a_final_test_of_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $test = CourseFinalTest::factory()->create([
            'course_id' => $course->id,
        ]);

        $response = $this->deleteJson("/api/courses/{$course->slug}/final-test", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_cannot_delete_final_test_of_another_course(): void
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $test = CourseFinalTest::factory()->create([
            'course_id' => $course2->id,
        ]);

        $response = $this->deleteJson("/api/courses/{$course1->slug}/final-test/{$test->id}", [], $this->getAuthHeaders());

        $response->assertStatus(404);

        $this->assertDatabaseHas('course_final_tests', [
            'id' => $test->id,
        ]);
    }

    public function test_user_cannot_delete_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/courses/{$course->slug}/final-test", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_delete_a_final_test(): void
    {
        $course = Course::factory()->create();
        $test = CourseFinalTest::factory()->create(['course_id' => $course->id]);

        $response = $this->deleteJson("/api/courses/{$course->slug}/final-test");

        $response->assertStatus(403);
    }
}
