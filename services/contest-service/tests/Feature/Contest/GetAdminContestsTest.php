<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAdminContestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_contests(): void
    {
        Contest::factory()->count(3)->create();

        $response = $this->getJson('/api/admin/contests', $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_cannot_list_admin_contests(): void
    {
        Contest::factory()->count(3)->create();

        $response = $this->getJson('/api/admin/contests', $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_admin_can_filter_contests_by_search_and_tags(): void
    {
        Contest::factory()->create([
            'title' => 'Math Olympiad',
            'tags' => ['math', 'competition']
        ]);
        Contest::factory()->create([
            'title' => 'Physics Challenge',
            'tags' => ['physics', 'science']
        ]);
        Contest::factory()->create([
            'title' => 'Advanced Math',
            'tags' => ['math']
        ]);

        // Search by title
        $response = $this->getJson('/api/admin/contests?search=Olympiad', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Filter by tags
        $response = $this->getJson('/api/admin/contests?tags[]=math', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(2, 'data');

        // Search and filter combined
        $response = $this->getJson('/api/admin/contests?search=Advanced&tags[]=math', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_contests_by_published_status(): void
    {
        Contest::factory()->published()->create();
        Contest::factory()->create();

        $response = $this->getJson('/api/admin/contests?published=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        $response = $this->getJson('/api/admin/contests?published=false', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_contests_by_trashed_status(): void
    {
        Contest::factory()->create();
        Contest::factory()->softDeleted()->create();

        $response = $this->getJson('/api/admin/contests', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data'); // Default only active

        $response = $this->getJson('/api/admin/contests?trashed=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(1, 'data'); // Only trashed

        $response = $this->getJson('/api/admin/contests?with_trashed=true', $this->getAuthHeaders());
        $response->assertStatus(200)->assertJsonCount(2, 'data'); // All (active + trashed)
    }
}
