<?php

namespace Tests\Feature\Lesson;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderLessonTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/sections/{section}/lessons/reorder
    // -------------------------

    public function test_admin_can_reorder_lessons(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);

        $lesson1 = Lesson::factory()->create(['section_id' => $section->id]);
        $lesson2 = Lesson::factory()->create(['section_id' => $section->id]);
        $lesson3 = Lesson::factory()->create(['section_id' => $section->id]);

        $payload = [
            'ids' => [
                $lesson3->id,
                $lesson1->id,
                $lesson2->id,
            ]
        ];

        $response = $this->patchJson("/api/sections/{$section->id}/lessons/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');

        $this->assertDatabaseHas('lessons', ['id' => $lesson3->id, 'order_index' => 1]);
        $this->assertDatabaseHas('lessons', ['id' => $lesson1->id, 'order_index' => 2]);
        $this->assertDatabaseHas('lessons', ['id' => $lesson2->id, 'order_index' => 3]);
    }

    public function test_admin_can_move_a_lesson_to_another_section(): void
    {
        $course = Course::factory()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);

        Lesson::factory()->create(['section_id' => $section1->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section1->id]);
        Lesson::factory()->create(['section_id' => $section1->id]);

        $payload = [
            'ids' => [
                $lesson->id
            ],
            'moved_lesson_id' => $lesson->id
        ];

        $response = $this->patchJson("/api/sections/{$section2->id}/lessons/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->assertDatabaseHas('lessons', ['id' => $lesson->id, 'order_index' => 1]);
    }

    public function test_cannot_reorder_lessons_if_course_is_soft_deleted(): void
    {
        $course = Course::factory()->softDeleted()->create();
        $section1 = Section::factory()->create(['course_id' => $course->id]);
        $section2 = Section::factory()->create(['course_id' => $course->id]);

        Lesson::factory()->create(['section_id' => $section1->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section1->id]);
        Lesson::factory()->create(['section_id' => $section1->id]);

        $payload = [
            'ids' => [
                $lesson->id
            ],
            'moved_lesson_id' => $lesson->id
        ];

        $response = $this->patchJson("/api/sections/{$section2->id}/lessons/reorder", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_reorder_lessons(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->patchJson("/api/sections/{$section->id}/lessons/reorder", [
            'ids' => [$lesson->id]
        ], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_reorder_lessons(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->patchJson("/api/sections/{$section->id}/lessons/reorder", [
            'ids' => [$lesson->id]
        ]);

        $response->assertStatus(403);
    }

    public function test_reorder_requires_all_lesson_ids(): void
    {
        $course = Course::factory()->create();
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['section_id' => $section->id]);
        $lesson2 = Lesson::factory()->create(['section_id' => $section->id]);

        // Omit lesson2
        $response = $this->patchJson("/api/sections/{$section->id}/lessons/reorder", [
            'ids' => [$lesson1->id]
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
        $section = Section::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['section_id' => $section->id]);
        $lesson2 = Lesson::factory()->create(['section_id' => $section->id]);

        $response = $this->patchJson("/api/sections/{$section->id}/lessons/reorder", [
            'ids' => [$lesson1->id, $lesson1->id]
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
