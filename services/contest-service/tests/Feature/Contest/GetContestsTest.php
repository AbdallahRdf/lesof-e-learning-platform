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
        Contest::factory()->count(3)->create();

        $response = $this->getJson('/api/contests');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'slug', 'summary', 'subject', 'cover_image', 'duration', 'is_premium', 'passing_score', 'tags']
                ],
                'links',
                'meta'
            ]);
    }

    public function test_soft_deleted_contest_are_not_listed(): void
    {
        Contest::factory()->count(3)->create();
        Contest::factory()->softDeleted()->create();

        $response = $this->getJson('/api/contests');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_contest_list_supports_cursor_pagination(): void
    {
        Contest::factory()->create(['created_at' => now()->subDays(2)]);
        $targetContest = Contest::factory()->create(['created_at' => now()->subDays(1)]);

        Contest::factory()->create(['created_at' => now()->subHours(5)]);
        $newestContest = Contest::factory()->create(['created_at' => now()]);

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
}