<?php

namespace Tests\Feature;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentType;
use App\Enums\ResourceType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class GetLessonTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_lesson_fails_for_non_existent_lessons()
    {
        $this->getJson("/api/lessons/{fake()->uuid()}")
            ->assertStatus(404);
    }

    public function test_get_lesson_fails_for_soft_deleted_courses()
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(404);
    }

    public function test_get_lesson_fails_for_requests_with_no_auth_headers()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $this->getJson("/api/lessons/{$lesson->id}")
            ->assertStatus(403);
    }

    public function test_get_lesson_fails_for_non_enrolled_users()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(403);
    }

    public function test_get_lesson_fails_for_trial_type_enrollment()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();

        Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::TRIAL,
            'source' => EnrollmentSource::TRIAL_TIER,
        ]);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value))
            ->assertStatus(403);
    }

    public function test_get_lesson_success_for_full_type_enrollment()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();
        $this->createFullEnrollment($userId, $course->id);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(200);
    }

    public function test_get_lesson_success_for_trial_type_enrollment_and_trial_available_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->hasFreeTrial()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();
        Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::TRIAL,
            'source' => EnrollmentSource::TRIAL_TIER,
        ]);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(200);
    }

    public function test_get_lesson_success_for_exteranl_link_type_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->externalLink()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();
        $this->createFullEnrollment($userId, $course->id);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'duration',
                    'resource_type',
                    'resource_url',
                    'order_index',
                    'is_trial_available',
                ]
            ])
            ->assertJsonPath('data.resource_type', ResourceType::EXTERNAL_LINK->value);

        $this->assertDatabaseHas('lesson_progress', [
            'lesson_id' => $lesson->id,
        ]);
    }

    public function test_get_lesson_success_for_video_type_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->video()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();
        $this->createFullEnrollment($userId, $course->id);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'duration',
                    'resource_type',
                    'resource_url',
                    'order_index',
                    'is_trial_available',
                    'expires_in',
                ]
            ])
            ->assertJsonPath('data.resource_type', ResourceType::VIDEO->value);

        $this->assertDatabaseCount('lesson_progress', 0);
    }

    public function test_get_lesson_success_for_pdf_type_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->pdf()->create(['section_id' => $section->id]);

        $userId = fake()->uuid();
        $this->createFullEnrollment($userId, $course->id);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::USER->value, $userId))
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'duration',
                    'resource_type',
                    'resource_url',
                    'order_index',
                    'is_trial_available',
                    'expires_in',
                ]
            ])
            ->assertJsonPath('data.resource_type', ResourceType::PDF->value);

        $this->assertDatabaseHas('lesson_progress', [
            'lesson_id' => $lesson->id,
        ]);
    }

    public function test_get_lesson_success_for_admin()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->hasFreeTrial()->create(['section_id' => $section->id]);

        $this->getJson("/api/lessons/{$lesson->id}", $this->getAuthHeaders(Role::ADMIN->value))
            ->assertStatus(200);
    }
}
