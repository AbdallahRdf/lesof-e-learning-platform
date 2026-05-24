<?php

namespace Tests\Feature\ContestMaterial;

use App\Enums\Role;
use App\Models\Contest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateContestMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_contest_material(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'file_path' => "contest-materials/document.pdf",
                'original_filename' => "document.pdf",
                'file_size' => 1024
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.original_filename', 'document.pdf');

        $this->assertDatabaseHas('contest_materials', [
            'contest_id' => $contest->id,
        ]);
    }

    public function test_admin_cannot_create_material_for_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'file_path' => "contest-materials/document.pdf",
                'original_filename' => "document.pdf",
                'file_size' => 1024
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_contest_material(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'file_path' => "contest-materials/document.pdf",
                'original_filename' => "document.pdf",
                'file_size' => 1024
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }
}
