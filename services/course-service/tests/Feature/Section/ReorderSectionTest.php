<?php

namespace Tests\Feature\Section;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderSectionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/courses/{course}/sections/reorder
    // -------------------------

    public function test_admin_can_reorder_sections(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);
        $section3 = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'ids' => [
                $section3->id,
                $section1->id,
                $section2->id,
            ]
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');

        $this->assertDatabaseHas('sections', ['id' => $section3->id, 'order_index' => 1]);
        $this->assertDatabaseHas('sections', ['id' => $section1->id, 'order_index' => 2]);
        $this->assertDatabaseHas('sections', ['id' => $section2->id, 'order_index' => 3]);
    }

    public function test_cannot_reorder_sections_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);

        $payload = [
            'ids' => [
                $section1->id,
            ]
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_reorder_sections(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", [
            'ids' => [$section->id]
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_reorder_sections(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", [
            'ids' => [$section->id]
        ]);

        $response->assertStatus(403);
    }

    public function test_reorder_requires_all_section_ids(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);

        // Omit section2
        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", [
            'ids' => [$section1->id]
        ], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                "error" => [
                    "code",
                    "type",
                    "message",
                    "details" => ["ids"]
                ]
            ]);
    }

    public function test_reorder_prevents_duplicate_ids(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);

        // Duplicate section1
        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", [
            'ids' => [$section1->id, $section1->id]
        ], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                "error" => [
                    "code",
                    "type",
                    "message",
                    "details" => ["ids"]
                ]
            ]);
    }

    public function test_ids_must_be_array(): void
    {
        $course = Course::factory()->create();

        $response = $this->patchJson("/api/courses/{$course->slug}/sections/reorder", [
            'ids' => 'invalid-string'
        ], $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                "error" => [
                    "code",
                    "type",
                    "message",
                    "details" => ["ids"]
                ]
            ]);
    }
}
