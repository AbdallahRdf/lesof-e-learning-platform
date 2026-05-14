<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteContestTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/contest/{contest}
    // -------------------------

    public function test_admin_can_delete_a_contest(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertSoftDeleted('contests', [
            'id' => $contest->id,
        ]);
    }

    public function test_user_cannot_delete_a_contest(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);

        $this->assertDatabaseHas('contests', [
            'id' => $contest->id,
            'deleted_at' => null,
        ]);
    }

    public function test_unauthenticated_request_cannot_delete_a_contest(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}");

        $response->assertStatus(403);
    }
}
