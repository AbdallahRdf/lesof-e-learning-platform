<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\Role;
use App\Models\AttemptAnswer;
use App\Models\Contest;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetAttemptDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_attempt_details_with_answers(): void
    {
        $userId = Str::uuid7();

        $contest = Contest::factory()->published()->create();

        $attempt = ContestAttempt::factory()->create([
            'user_id' => $userId,
            'contest_id' => $contest->id,
        ]);

        AttemptAnswer::factory()->count(3)->create([
            'attempt_id' => $attempt->id
        ]);

        $response = $this->getJson("/api/contests/attempts/{$attempt->id}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $attempt->id)
            ->assertJsonCount(3, 'data.answers');
    }

    public function test_user_cannot_view_others_attempt_details(): void
    {
        $userId = Str::uuid7();
        $otherUserId = Str::uuid7();

        $contest = Contest::factory()->published()->create();

        $attempt = ContestAttempt::factory()->create([
            'user_id' => $otherUserId,
            'contest_id' => $contest->id,
        ]);

        $response = $this->getJson("/api/contests/attempts/{$attempt->id}", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(403);
    }
}
