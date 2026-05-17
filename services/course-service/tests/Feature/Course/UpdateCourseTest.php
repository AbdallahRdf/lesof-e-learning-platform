<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCourseTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /api/courses/{course}
    // -------------------------

    public function test_admin_can_update_a_course(): void
    {
        $course = Course::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Laravel Course')
            ->assertJsonPath('data.summary', 'Updated summary.');

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ]);
    }

    public function test_cannot_update_a_soft_deleted_course(): void
    {
        $course = Course::factory()->softDeleted()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
            'summary' => 'Updated summary.',
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_course(): void
    {
        $course = Course::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_update_a_course(): void
    {
        $course = Course::factory()->free()->create();

        $payload = [
            'title' => 'Updated Laravel Course',
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload);

        $response->assertStatus(403);
    }

    public function test_updating_to_premium_requires_price_and_has_trial(): void
    {
        $course = Course::factory()->free()->create();

        $payload = [
            'is_premium' => true,
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => ['price', 'has_trial']
                ]
            ]);
    }

    public function test_can_update_course_to_premium(): void
    {
        $course = Course::factory()->free()->create();

        $payload = [
            'is_premium' => true,
            'price' => 59.99,
            'has_trial' => true,
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'is_premium' => true,
            'price' => 59.99,
            'has_trial' => true,
        ]);
    }

    public function test_can_publish_course(): void
    {
        $course = Course::factory()->create();

        $payload = [
            'is_published' => true,
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.is_published', true);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'is_published' => true,
        ]);
    }

    public function test_can_unpublish_course()
    {
        $course = Course::factory()->published()->create();

        $payload = [
            'is_published' => false,
        ];

        $response = $this->patchJson("/api/courses/{$course->slug}", $payload, $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.is_published', false);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'is_published' => false,
        ]);
    }
}
