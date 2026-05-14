<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreContestTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /api/contests/{contest}/restore
    // -------------------------

    public function test_admin_can_restore_a_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->postJson("/api/contests/{$contest->slug}/restore", [], $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $contest->id);

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'deleted_at' => null,
        ]);
    }

    public function test_user_cannot_restore_a_contest(): void
    {
        $contest = Contest::factory()->create();
        $contest->delete();

        $response = $this->postJson("/api/contests/{$contest->slug}/restore", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_restore_a_contest(): void
    {
        $contest = Contest::factory()->create();
        $contest->delete();

        $response = $this->postJson("/api/contests/{$contest->slug}/restore");

        $response->assertStatus(403);
    }

    public function test_cannot_restore_non_deleted_contest(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->postJson("/api/contests/{$contest->slug}/restore", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }
}
