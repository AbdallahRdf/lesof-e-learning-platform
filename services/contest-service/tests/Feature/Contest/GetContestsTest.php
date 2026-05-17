<?php

namespace Tests\Feature\Contest;

use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetContestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_list_contest(): void
    {
        Contest::factory()->published()->count(3)->create();

        $response = $this->getJson('/api/contests');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'slug', 'summary', 'cover_image', 'duration', 'is_premium', 'passing_score', 'tags']
                ],
                'links',
                'meta'
            ]);
    }

    public function test_soft_deleted_contest_are_not_listed(): void
    {
        Contest::factory()->published()->count(3)->create();
        Contest::factory()->published()->softDeleted()->create();

        $response = $this->getJson('/api/contests');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_contest_list_supports_cursor_pagination(): void
    {
        Contest::factory()->published()->create(['created_at' => now()->subDays(2)]);
        $targetContest = Contest::factory()->published()->create(['created_at' => now()->subDays(1)]);

        Contest::factory()->published()->create(['created_at' => now()->subHours(5)]);
        $newestContest = Contest::factory()->published()->create(['created_at' => now()]);

        // Get the first page (2 per page)
        $response = $this->getJson('/api/contests?per_page=2');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->assertEquals($newestContest->id, $response->json('data.0.id'));

        $nextCursor = $response->json('meta.next_cursor');
        $this->assertNotNull($nextCursor);

        // Get the second page
        $secondResponse = $this->getJson("/api/contests?per_page=2&cursor={$nextCursor}");

        $secondResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // The first item of the second page should be the 3rd newest contest
        $this->assertEquals($targetContest->id, $secondResponse->json('data.0.id'));
    }

    public function test_anyone_can_filter_contests_by_search_and_tags(): void
    {
        Contest::factory()->published()->create([
            'title' => 'Math Olympiad',
            'tags' => ['math', 'competition']
        ]);
        Contest::factory()->published()->create([
            'title' => 'Physics Challenge',
            'tags' => ['physics', 'science']
        ]);
        Contest::factory()->published()->create([
            'title' => 'Advanced Math',
            'tags' => ['math']
        ]);

        // Search by title
        $response = $this->getJson('/api/contests?search=Olympiad');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Filter by tags
        $response = $this->getJson('/api/contests?tags[]=math');
        $response->assertStatus(200)->assertJsonCount(2, 'data');

        // Search and filter combined
        $response = $this->getJson('/api/contests?search=Advanced&tags[]=math');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }
}