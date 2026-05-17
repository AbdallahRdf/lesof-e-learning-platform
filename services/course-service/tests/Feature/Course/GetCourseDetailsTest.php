<?php

namespace Tests\Feature\Course;

use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Str;
use Tests\TestCase;

class GetCourseDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_404_for_non_existent_course_slug(): void
    {
        $this->getJson('/api/courses/ghost-course')
            ->assertStatus(404);
    }

    public function test_cannot_get_a_soft_deleted_course_details(): void
    {
        $course = Course::factory()->published()->softDeleted()->create();

        $response = $this->getJson("/api/courses/{$course->slug}");

        $response->assertStatus(404);
    }

    public function test_unauthenticated_user_can_view_course_outline(): void
    {
        $course = Course::factory()->published()->has(
            Section::factory()->has(Lesson::factory()->count(2))
        )->create();

        $response = $this->getJson("/api/courses/{$course->slug}");

        $response->assertStatus(200)
            ->assertJsonPath('data.enrollment.enrolled', false)
            ->assertJsonPath('data.enrollment.access_type', null)
            ->assertJsonCount(1, 'data.sections')
            ->assertJsonPath('data.sections.0.lessons.0.progress', null)
            ->assertJsonPath('data.sections.0.lessons.0.locked', true);
    }
    public function test_enrolled_user_can_see_their_lesson_progress(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create();
        $section = Section::factory()->for($course)->create();
        $lesson = Lesson::factory()->for($section)->create();

        $enrollment = Enrollment::factory()->full()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
        ]);

        LessonProgress::factory()->completed()->create([
            'enrollment_id' => $enrollment->id,
            'lesson_id' => $lesson->id,
        ]);

        $response = $this->getJson("/api/courses/{$course->slug}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonPath('data.enrollment.enrolled', true)
            ->assertJsonPath('data.enrollment.access_type', EnrollmentType::FULL->value)
            ->assertJsonPath('data.sections.0.lessons.0.progress.completed', true)
            ->assertJsonPath('data.sections.0.lessons.0.locked', false);
    }

    public function test_trial_user_sees_premium_lessons_as_locked(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create(['is_premium' => true]);
        $section = Section::factory()->for($course)->create();

        $trialLesson = Lesson::factory()->for($section)->create(['is_trial_available' => true]);
        $premiumLesson = Lesson::factory()->for($section)->create(['is_trial_available' => false]);

        Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::TRIAL
        ]);

        $response = $this->getJson("/api/courses/{$course->slug}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonPath('data.sections.0.lessons.0.locked', false) // Trial available
            ->assertJsonPath('data.sections.0.lessons.1.locked', true);  // Premium
    }

    public function test_authenticated_but_unenrolled_user_sees_locked_content(): void
    {
        $userId = Str::uuid7();

        $course = Course::factory()->published()->create(['is_premium' => true]);

        $response = $this->getJson("/api/courses/{$course->slug}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonPath('data.enrollment.enrolled', false)
            ->assertJsonPath('data.enrollment.access_type', null);
    }
}