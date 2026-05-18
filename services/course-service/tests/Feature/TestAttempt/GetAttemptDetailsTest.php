<?php

namespace Tests\Feature\TestAttempt;

use App\Enums\Role;
use App\Models\AttemptAnswer;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetAttemptDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_attempt_details_with_answers(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create();
        CourseFinalTest::factory()->for($course)->create();
        $enrollment = Enrollment::factory()->for($course)->create(['user_id' => $userId]);

        $attempt = TestAttempt::factory()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $course->finalTest->id,
        ]);

        AttemptAnswer::factory()->count(3)->create([
            'attempt_id' => $attempt->id
        ]);

        $response = $this->getJson("/api/test-attempts/{$attempt->id}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $attempt->id)
            ->assertJsonCount(3, 'data.answers');
    }

    public function test_user_cannot_view_others_attempt_details(): void
    {
        $userId = Str::uuid7();
        $otherUserId = Str::uuid7();

        $course = Course::factory()->published()->create();
        CourseFinalTest::factory()->for($course)->create();
        $enrollment = Enrollment::factory()->for($course)->create(['user_id' => $otherUserId]);

        $attempt = TestAttempt::factory()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $course->finalTest->id,
        ]);

        $response = $this->getJson("/api/test-attempts/{$attempt->id}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(403);
    }

    public function test_cannot_view_deleted_course_attempt_details(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->softDeleted()->create();
        CourseFinalTest::factory()->for($course)->create();
        $enrollment = Enrollment::factory()->for($course)->create(['user_id' => $userId]);

        $attempt = TestAttempt::factory()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $course->finalTest->id,
        ]);

        AttemptAnswer::factory()->count(3)->create([
            'attempt_id' => $attempt->id
        ]);

        $response = $this->getJson("/api/test-attempts/{$attempt->id}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(404);
    }
}
