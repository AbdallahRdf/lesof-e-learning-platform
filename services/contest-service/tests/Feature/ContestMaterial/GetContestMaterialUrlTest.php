<?php

namespace Tests\Feature\ContestMaterial;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetContestMaterialUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_get_material_url_for_any_contests(): void
    {
        $contest = Contest::factory()->premium()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $response = $this->getJson(
            "/api/contests/materials/{$material->id}/url",
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'url',
                    'expires_in'
                ]
            ]);
    }


    public function test_authenticated_user_can_get_material_url_of_free_contests(): void
    {
        $contest = Contest::factory()->free()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $response = $this->getJson(
            "/api/contests/materials/{$material->id}/url",
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'url',
                    'expires_in'
                ]
            ]);
    }

    public function test_authenticated_user_can_get_material_url_of_premium_contests_with_access(): void
    {
        $contest = Contest::factory()->premium()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $userId = Str::uuid7();

        $this->createFullAccess($userId, $contest->id);

        $response = $this->getJson(
            "/api/contests/materials/{$material->id}/url",
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'url',
                    'expires_in'
                ]
            ]);
    }

    public function test_authenticated_user_cannot_get_material_url_of_premium_contests_without_access(): void
    {
        $contest = Contest::factory()->premium()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $response = $this->getJson(
            "/api/contests/materials/{$material->id}/url",
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_get_public_url(): void
    {
        $material = ContestMaterial::factory()->create();

        $response = $this->getJson("/api/contests/materials/{$material->id}/url");

        $response->assertStatus(403);
    }

    public function test_admin_cannot_get_material_url_of_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $response = $this->getJson(
            "/api/contests/materials/{$material->id}/url",
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }
}
