<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAdminCourseDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_course_details_without_progress(): void
    {
        $course = Course::factory()->create();

        $response = $this->getJson("/api/admin/courses/{$course->slug}", $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.title', $course->title)
            ->assertJsonMissing(['data' => ['enrollment' => []]]); // Admin resource should not have enrollment
    }

    public function test_user_cannot_view_admin_course_details(): void
    {
        $course = Course::factory()->create();

        $response = $this->getJson("/api/admin/courses/{$course->slug}", $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
