<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAdminContestDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_contest_details_without_progress(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->getJson("/api/admin/contests/{$contest->slug}", $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $contest->id)
            ->assertJsonPath('data.title', $contest->title)
            ->assertJsonMissing(['data' => ['access' => []]]); // Admin resource should not have access/attempt progress
    }

    public function test_user_cannot_view_admin_contest_details(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->getJson("/api/admin/contests/{$contest->slug}", $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}
