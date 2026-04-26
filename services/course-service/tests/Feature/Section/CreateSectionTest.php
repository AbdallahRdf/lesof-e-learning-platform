<?php

namespace Tests\Feature\Section;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSectionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/courses/{course}/sections
    // -------------------------

    public function test_admin_can_create_a_section(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'title' => 'Introduction to PHP',
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/sections", $payload, $this->getAuthHeaders());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'order_index'
                ],
            ])
            ->assertJsonPath('data.title', 'Introduction to PHP');

        $this->assertDatabaseHas('sections', [
            'course_id' => $course->id,
            'title' => 'Introduction to PHP',
        ]);
    }

    public function test_cannot_create_a_section_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $payload = [
            'title' => 'Introduction to PHP',
        ];

        $response = $this->postJson("/api/courses/{$course->slug}/sections", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_a_section(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/sections", [
            'title' => 'Introduction to PHP',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_create_a_section(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/sections", [
            'title' => 'Introduction to PHP',
        ]);

        $response->assertStatus(403);
    }

    public function test_title_is_required_to_create_a_section(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/sections", [], $this->getAuthHeaders());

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

    public function test_title_must_not_exceed_255_characters(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson("/api/courses/{$course->slug}/sections", [
            'title' => str_repeat('a', 256),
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
