<?php

namespace Tests\Feature\ContestAccess;

use App\Enums\AccessRevocationReason;
use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRevokeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_revoke_access(): void
    {
        $contest = Contest::factory()->create();
        $adminId = fake()->uuid();

        $access = ContestAccess::factory()->create([
            'contest_id' => $contest->id,
        ]);

        $response = $this->deleteJson(
            "/api/admin/accesses/{$access->id}",
            [],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        $response->assertStatus(204);

        $this->assertSoftDeleted('contest_accesses', [
            'id' => $access->id,
            'revocation_reason' => AccessRevocationReason::ADMIN_REVOKED->value,
            'revoked_by' => $adminId,
        ]);
    }

    public function test_admin_cannot_revoke_access_to_a_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $access = ContestAccess::factory()->create([
            'contest_id' => $contest->id,
        ]);

        $response = $this->deleteJson(
            "/api/admin/accesses/{$access->id}",
            [],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_use_admin_revoke_route(): void
    {
        $access = ContestAccess::factory()->create();

        $response = $this->deleteJson(
            "/api/admin/accesses/{$access->id}",
            [],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);

        $this->assertDatabaseHas('contest_accesses', [
            'id' => $access->id,
            'deleted_at' => null,
        ]);
    }
}
