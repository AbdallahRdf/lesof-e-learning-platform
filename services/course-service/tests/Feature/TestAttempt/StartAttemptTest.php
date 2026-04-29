<?php

namespace Tests\Feature\FinalTest;

use App\Enums\AttemptStatus;
use App\Enums\EnrollmentSource;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartAttemptTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // POST /api/courses/{course}/final-test/attempts (Student)
    // -------------------------------------------------------

    public function test_student_receives_final_test_without_correct_answers(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);
        $this->markAllLessonsCompleted($enrollment, $data['course']);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'attempt' => ['id', 'enrollment_id', 'test_id', 'status', 'started_at'],
                    'test' => ['id', 'duration', 'max_retries', 'passing_score', 'questions'],
                ],
            ]);

        // Verify is_correct is NOT present in student view
        $questions = $response->json('data.test.questions');
        $this->assertNotEmpty($questions);

        foreach ($questions as $question) {
            foreach ($question['choices'] as $choice) {
                $this->assertArrayNotHasKey('is_correct', $choice);
            }
        }
    }

    public function test_starting_final_test_returns_existing_in_progress_test_attempt_if_not_expired(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);
        $this->markAllLessonsCompleted($enrollment, $data['course']);

        $testAttempt = TestAttempt::factory()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id,
        ]);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'attempt' => ['id', 'enrollment_id', 'test_id', 'status', 'started_at'],
                    'test' => ['id', 'duration', 'max_retries', 'passing_score', 'questions'],
                ],
            ])
            ->assertJsonPath('data.attempt.id', $testAttempt->id);

        $this->assertDatabaseCount('test_attempts', 1);

        $this->assertDatabaseHas('test_attempts', [
            'id' => $testAttempt->id
        ]);
    }

    public function test_starting_final_test_returns_new_test_attempt_if_expired(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);
        $this->markAllLessonsCompleted($enrollment, $data['course']);

        $testAttempt = TestAttempt::factory()->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id,
            'started_at' => now()->subSeconds(700)
        ]);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201);

        $this->assertDatabaseCount('test_attempts', 2);
        $this->assertDatabaseHas('test_attempts', [
            'id' => $testAttempt->id,
            'status' => AttemptStatus::ABANDONED->value
        ]);
    }

    public function test_start_final_test_fails_when_max_retries_is_reached(): void
    {
        $data = $this->createCourseWithTest(maxRetries: 1);
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);
        $this->markAllLessonsCompleted($enrollment, $data['course']);

        TestAttempt::factory(1)->create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id,
            'started_at' => now()->subSeconds(800)
        ]);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }

    public function test_cannot_start_final_test_that_does_not_exist(): void
    {
        $course = Course::factory()->create();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$course->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(404);
    }

    public function test_cannot_start_final_test_without_enrollment(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }

    public function test_cannot_start_final_test_without_completing_all_lessons(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $this->createFullEnrollment($userId, $data['course']->id);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }

    public function test_cannot_start_final_test_with_trial_type_enrollment(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();

        $enrollment = Enrollment::factory()->trial()->create([
            'user_id' => $userId,
            'course_id' => $data['course']->id,
            'source' => EnrollmentSource::TRIAL_TIER,
        ]);

        $this->markAllLessonsCompleted($enrollment, $data['course']);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(403);
    }

    public function test_user_can_start_final_test_with_full_type_enrollment_and_lessons_completed(): void
    {
        $data = $this->createCourseWithTest();
        $userId = fake()->uuid();
        $enrollment = $this->createFullEnrollment($userId, $data['course']->id);
        $this->markAllLessonsCompleted($enrollment, $data['course']);

        $response = $this->postJson(
            "/api/courses/{$data['course']->slug}/final-test/attempts",
            [],
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201);

        $this->assertDatabaseHas('test_attempts', [
            'enrollment_id' => $enrollment->id,
            'test_id' => $data['test']->id,
            'status' => AttemptStatus::IN_PROGRESS->value,
        ]);
    }

}
