<?php

namespace Tests\Feature\ContestAttempt;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetUserAttemptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_get_paginated_list_of_their_attempts(): void
    {
        $userId = Str::uuid7();

        $contest = Contest::factory()->published()->create();

        ContestAttempt::factory()->count(25)->create([
            'user_id' => $userId,
            'contest_id' => $contest->id,
        ]);

        $response = $this->getJson("/api/contests/{$contest->slug}/attempts", $this->getAuthHeaders(Role::USER->value, $userId));

        $response->assertStatus(200)
            ->assertJsonCount(15, 'data') // Default pagination 15
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'attempt_type', 'score', 'status', 'started_at', 'completed_at']
                ],
                'links',
                'meta'
            ]);
    }
}
