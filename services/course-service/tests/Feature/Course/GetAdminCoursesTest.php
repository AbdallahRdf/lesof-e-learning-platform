<?php

namespace Tests\Feature\Course;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAdminCoursesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_courses(): void
    {
        Course::factory()->count(3)->create();

        $response = $this->getJson('/api/admin/courses', $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_cannot_list_admin_courses(): void
    {
        Course::factory()->count(3)->create();

        $response = $this->getJson('/api/admin/courses', $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_can_filter_courses_by_search_and_tags(): void
    {
        Course::factory()->create([
            'title' => 'Laravel Mastery',
            'tags' => ['php', 'backend']
        ]);
        Course::factory()->create([
            'title' => 'React Basics',
            'tags' => ['js', 'frontend']
        ]);
        Course::factory()->create([
            'title' => 'Advanced PHP',
            'tags' => ['php']
        ]);

        // Search by title
        $response = $this->getJson('/api/admin/courses?search=Laravel', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Filter by tags
        $response = $this->getJson('/api/admin/courses?tags[]=php', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(2, 'data');

        // Search and filter combined
        $response = $this->getJson('/api/admin/courses?search=Advanced&tags[]=php', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_courses_by_published_status(): void
    {
        Course::factory()->published()->create();
        Course::factory()->create();

        $response = $this->getJson('/api/admin/courses?published=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        $response = $this->getJson('/api/admin/courses?published=false', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_courses_by_trashed_status(): void
    {
        Course::factory()->create();
        Course::factory()->softDeleted()->create();

        $response = $this->getJson('/api/admin/courses', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data'); // Default only active

        $response = $this->getJson('/api/admin/courses?trashed=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data'); // Only trashed

        $response = $this->getJson('/api/admin/courses?with_trashed=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(2, 'data'); // All (active + trashed)
    }
}
