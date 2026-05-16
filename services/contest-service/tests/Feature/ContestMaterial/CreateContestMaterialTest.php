<?php

namespace Tests\Feature\ContestMaterial;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateContestMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_contest_material(): void
    {
        Storage::fake('local');
        $contest = Contest::factory()->create();

        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'title' => 'Contest Rules',
                'file' => $file,
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Contest Rules')
            ->assertJsonPath('data.original_filename', 'document.pdf');

        $this->assertDatabaseHas('contest_materials', [
            'contest_id' => $contest->id,
            'title' => 'Contest Rules',
            'original_filename' => 'document.pdf',
        ]);

        Storage::disk('local')->assertExists(ContestMaterial::find($response->json('data.id'))->file_path);
    }

    public function test_admin_cannot_create_material_for_soft_deleted_contest(): void
    {
        Storage::fake('local');
        $contest = Contest::factory()->softDeleted()->create();

        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'title' => 'Contest Rules',
                'file' => $file,
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_contest_material(): void
    {
        Storage::fake('local');
        $contest = Contest::factory()->create();

        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->postJson(
            "/api/contests/{$contest->slug}/materials",
            [
                'title' => 'Contest Rules',
                'file' => $file,
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }
}
