<?php

namespace Tests;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Choice;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\Section;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Redis::flushdb();

        Storage::fake('s3_private');

        Storage::fake('s3_public');
    }

    protected function getAuthHeaders(?string $userRole = null, ?string $userId = null)
    {
        return [
            'x-user-id' => $userId ?? fake()->uuid(),
            'x-user-role' => $userRole ?? Role::ADMIN->value,
            'x-user-email' => fake()->email(),
            'x-user-first-name' => fake()->firstName(),
            'x-user-last-name' => fake()->lastName(),
        ];
    }

    // -------------------------------------------------------
    // Helper: build a full course with test, questions, choices
    // -------------------------------------------------------

    protected function createCourseWithTest(int $passingScore = 70, ?int $maxRetries = null): array
    {
        $course = Course::factory()->free()->create();

        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $test = CourseFinalTest::factory()->create([
            'course_id' => $course->id,
            'passing_score' => $passingScore,
            'duration' => 600,
            'max_retries' => $maxRetries
        ]);

        // Question 1: weight 2
        $q1 = Question::factory()->singleChoice()->create([
            'test_id' => $test->id,
            'weight' => 2,
            'order_index' => 1,
        ]);
        $q1CorrectChoice = Choice::factory()->create([
            'question_id' => $q1->id,
            'is_correct' => true,
            'order_index' => 1,
        ]);
        $q1WrongChoice = Choice::factory()->create([
            'question_id' => $q1->id,
            'is_correct' => false,
            'order_index' => 2,
        ]);

        // Question 2: weight 3
        $q2 = Question::factory()->singleChoice()->create([
            'test_id' => $test->id,
            'weight' => 3,
            'order_index' => 2,
        ]);
        $q2CorrectChoice = Choice::factory()->create([
            'question_id' => $q2->id,
            'is_correct' => true,
            'order_index' => 1,
        ]);
        $q2WrongChoice = Choice::factory()->create([
            'question_id' => $q2->id,
            'is_correct' => false,
            'order_index' => 2,
        ]);

        return [
            'course' => $course,
            'section' => $section,
            'lesson' => $lesson,
            'test' => $test,
            'q1' => $q1,
            'q1_correct' => $q1CorrectChoice,
            'q1_wrong' => $q1WrongChoice,
            'q2' => $q2,
            'q2_correct' => $q2CorrectChoice,
            'q2_wrong' => $q2WrongChoice,
        ];
    }

    protected function createFullEnrollment(string $userId, string $courseId, ?EnrollmentSource $source = null): Enrollment
    {
        return Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $courseId,
            'enrollment_type' => EnrollmentType::FULL,
            'source' => $source ?? EnrollmentSource::PAYMENT,
        ]);
    }

    protected function markAllLessonsCompleted(Enrollment $enrollment, Course $course): void
    {
        $lessonIds = Lesson::whereIn(
            'section_id',
            $course->sections()->select('id')
        )->pluck('id');

        foreach ($lessonIds as $lessonId) {
            LessonProgress::factory()->completed()->create([
                'enrollment_id' => $enrollment->id,
                'lesson_id' => $lessonId,
            ]);
        }
    }

    // -------------------------------------------------------
    // Helper: Append a multi-choice question to an existing test
    // -------------------------------------------------------

    protected function appendMultiChoiceQuestion(string $testId, int $weight = 10): array
    {
        $question = Question::factory()->multipleChoice()->create([
            'test_id' => $testId,
            'weight' => $weight,
        ]);

        $c1 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
        $c2 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
        $w1 = Choice::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

        return [
            'question' => $question,
            'c1' => $c1,
            'c2' => $c2,
            'w1' => $w1,
        ];
    }

}
