<?php

namespace Tests\Unit\Services;

use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Services\AccessControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AccessControlServiceTest extends TestCase
{
    use RefreshDatabase;

    private AccessControlService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AccessControlService();
    }

    public function test_throws_403_if_user_is_not_enrolled()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage("You need to enroll in this course to access the lesson");

        try {
            $this->service->canAccessLesson(fake()->uuid(), $lesson);
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_throws_403_if_trial_enrolled_user_accesses_non_trial_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'is_trial_available' => false
        ]);

        $userId = fake()->uuid();
        Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::TRIAL
        ]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage("You need to purchase the course to access this lesson");

        $this->service->canAccessLesson($userId, $lesson);
    }

    public function test_allows_access_for_trial_enrolled_user_on_trial_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'is_trial_available' => true
        ]);

        $userId = fake()->uuid();
        $enrollment = Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::TRIAL
        ]);

        $result = $this->service->canAccessLesson($userId, $lesson);

        $this->assertEquals($enrollment->id, $result);
    }

    public function test_allows_access_for_full_enrolled_user_on_any_lesson()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'is_trial_available' => false
        ]);

        $userId = fake()->uuid();
        $enrollment = Enrollment::factory()->create([
            'user_id' => $userId,
            'course_id' => $course->id,
            'enrollment_type' => EnrollmentType::FULL
        ]);

        $result = $this->service->canAccessLesson($userId, $lesson);

        $this->assertEquals($enrollment->id, $result);
    }

    public function test_allows_full_access_for_admin()
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create([
            'section_id' => $section->id,
            'is_trial_available' => false
        ]);

        $result = $this->service->canAccessLesson(fake()->uuid(), $lesson, Role::ADMIN);

        $this->assertNull($result);
    }
}