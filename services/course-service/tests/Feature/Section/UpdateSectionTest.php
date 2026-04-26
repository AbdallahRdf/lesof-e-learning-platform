<?php

namespace Tests\Feature\Section;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateSectionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/courses/{course}/sections/{section}
    // -------------------------

    public function test_admin_can_update_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'title' => 'Updated Title',
        ];

        $response = $this->patchJson("/api/sections/{$section->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'order_index'
                ],
            ])
            ->assertJsonPath('data.title', 'Updated Title');

        $this->assertDatabaseHas('sections', [
            'id' => $section->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_cannot_update_section_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'title' => 'Updated Title',
        ];

        $response = $this->patchJson("/api/sections/{$section->id}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/sections/{$section->id}", [
            'title' => 'Updated Title',
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_update_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/sections/{$section->id}", [
            'title' => 'Updated Title',
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_update_a_section_from_another_course(): void
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course1->id]);

        // Attempt to update section of course1 via course2's route
        $response = $this->patchJson("/api/courses/{$course2->slug}/sections/{$section->id}", [
            'title' => 'Updated Title',
        ], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_title_is_required_to_update_a_section(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/sections/{$section->id}", [], $this->getAuthHeaders());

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
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/sections/{$section->id}", [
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
