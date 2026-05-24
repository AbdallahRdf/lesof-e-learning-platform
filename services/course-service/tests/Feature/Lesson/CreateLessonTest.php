<?php

namespace Tests\Feature\Lesson;

use App\Enums\ResourceType;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateLessonTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/sections/{section}/lessons
    // -------------------------

    public function test_admin_can_create_a_lesson_with_external_link(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'title' => 'Introduction to Laravel',
            'duration' => 600,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_path' => 'https://youtube.com/watch?v=12345',
            'is_trial_available' => true,
        ];

        $response = $this->postJson("/api/sections/{$section->id}/lessons", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'duration',
                    'resource_type',
                    'resource_url',
                    'order_index',
                    'is_trial_available',
                ],
            ])
            ->assertJsonPath('data.title', 'Introduction to Laravel');

        $this->assertDatabaseHas('lessons', [
            'section_id' => $section->id,
            'title' => 'Introduction to Laravel',
            'duration' => 600,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_path' => 'https://youtube.com/watch?v=12345',
            'is_trial_available' => true,
        ]);

        $this->assertEquals(600, $course->fresh()->duration);
    }

    public function test_cannot_create_a_lesson_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'title' => 'Introduction to Laravel',
            'duration' => 600,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_path' => 'https://youtube.com/watch?v=12345',
            'is_trial_available' => true,
        ];

        $response = $this->postJson("/api/sections/{$section->id}/lessons", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->postJson("/api/sections/{$section->id}/lessons", [
            'title' => 'Introduction to PHP',
            'duration' => 600,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_path' => 'https://youtube.com/watch?v=123',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_create_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->postJson("/api/sections/{$section->id}/lessons", [
            'title' => 'Introduction to PHP',
        ]);

        $response->assertStatus(403);
    }

    public function test_title_is_required_to_create_a_lesson(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->postJson("/api/sections/{$section->id}/lessons", [
            'duration' => 600,
            'resource_type' => ResourceType::EXTERNAL_LINK->value,
            'resource_url' => 'https://youtube.com/watch?v=123',
        ], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                "error" => [
                    "code",
                    "type",
                    "message",
                    "details" => ["title"]
                ]
            ]);
    }
}
