<?php

namespace Tests\Feature\ContestAccess;

use App\Enums\AccessSource;
use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGrantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_grant_access_to_non_enrolled_users(): void
    {
        $contest = Contest::factory()->premium()->create();
        $adminId = fake()->uuid();
        $targetUserId = fake()->uuid();

        $response = $this->postJson(
            '/api/admin/accesses',
            [
                'user_id' => $targetUserId,
                'contest_id' => $contest->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $targetUserId)
            ->assertJsonPath('data.contest_id', $contest->id)
            ->assertJsonPath('data.source', AccessSource::ADMIN_MANUAL->value)
            ->assertJsonPath('data.source_reference_id', $adminId);

        $this->assertDatabaseHas('contest_accesses', [
            'user_id' => $targetUserId,
            'contest_id' => $contest->id,
            'source' => AccessSource::ADMIN_MANUAL->value,
            'source_reference_id' => $adminId,
        ]);
    }

    public function test_admin_cannot_grant_access_if_already_granted(): void
    {
        $contest = Contest::factory()->create();
        $targetUserId = fake()->uuid();

        ContestAccess::factory()->adminManual()->create([
            'user_id' => $targetUserId,
            'contest_id' => $contest->id,
        ]);

        $response = $this->postJson(
            '/api/admin/accesses',
            [
                'user_id' => $targetUserId,
                'contest_id' => $contest->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(409);
    }

    public function test_user_cannot_use_admin_grant_route(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->postJson(
            '/api/admin/accesses',
            [
                'user_id' => fake()->uuid(),
                'contest_id' => $contest->id,
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_admin_cannot__grant_access_to_soft_deleted_contests(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->postJson(
            '/api/admin/accesses',
            [
                'user_id' => fake()->uuid(),
                'contest_id' => $contest->id,
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(404);
    }
}
