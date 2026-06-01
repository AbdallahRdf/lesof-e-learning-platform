<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestAttempt;
use App\Models\ContestMaterial;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetContestDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_404_for_non_existent_contest_slug(): void
    {
        $this->getJson('/api/contests/ghost-coontest')
            ->assertStatus(404);
    }

    public function test_cannot_get_a_soft_deleted_contest_details(): void
    {
        $contest = Contest::factory()->published()->softDeleted()->create();

        $response = $this->getJson("/api/contests/{$contest->slug}");

        $response->assertStatus(404);
    }

    public function test_unauthenticated_user_and_authenticated_one_can_view_contest_outline(): void
    {
        $contest = Contest::factory()->published()->create();
        Question::factory(2)->create([
            'contest_id' => $contest->id
        ]);
        ContestMaterial::factory(3)->create([
            'contest_id' => $contest->id
        ]);

        $response = $this->getJson("/api/contests/{$contest->slug}");

        $response->assertStatus(200)
            ->assertJsonPath('data.access_type', null)
            ->assertJsonCount(3, 'data.materials')
            ->assertJsonPath('data.questions_count', 2);
    }

    public function test_user_sees_their_recent_attempts(): void
    {
        $userId = Str::uuid7();

        $contest = Contest::factory()->free()->published()->create();
        ContestAttempt::factory(4)->completed()->fullAttemptType()->create([
            'contest_id' => $contest->id,
            'user_id' => $userId
        ]);

        $response = $this->getJson("/api/contests/{$contest->slug}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonCount(4, 'data.attempts');
    }
}