<?php

namespace Tests\Feature\TestAttempt;

use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetUserAttemptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_get_paginated_list_of_their_attempts(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create();
        CourseFinalTest::factory()->for($course)->create();
        $enrollment = Enrollment::factory()->for($course)->create(['user_id' => $userId]);

        TestAttempt::factory()->count(25)->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $course->finalTest->id,
        ]);

        $response = $this->getJson("/api/courses/{$course->slug}/final-test/attempts", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonCount(15, 'data') // Default pagination 15
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'enrollment_id', 'test_id', 'score', 'status', 'started_at', 'completed_at']
                ],
                'links',
                'meta'
            ]);
    }

    public function test_cannot_get_attempts_if_not_enrolled(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create();
        CourseFinalTest::factory()->for($course)->create();

        $response = $this->getJson("/api/courses/{$course->slug}/final-test/attempts", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(403);
    }
}
