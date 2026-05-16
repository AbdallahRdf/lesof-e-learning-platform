<?php

namespace Tests\Feature\ContestMaterial;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateContestMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_contest_material_title(): void
    {
        $material = ContestMaterial::factory()->create(['title' => 'Old Title']);

        $response = $this->patchJson(
            "/api/contests/materials/{$material->id}",
            [
                'title' => 'New Title',
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'New Title');

        $this->assertDatabaseHas('contest_materials', [
            'id' => $material->id,
            'title' => 'New Title',
        ]);
    }

    public function test_admin_can_update_contest_material_file(): void
    {
        Storage::fake('local');
        $oldFile = UploadedFile::fake()->create('old.pdf', 100);
        $oldPath = $oldFile->store('pdfs', 'local');

        $material = ContestMaterial::factory()->create([
            'file_path' => $oldPath,
            'original_filename' => 'old.pdf',
        ]);

        $newFile = UploadedFile::fake()->create('new.pdf', 200);

        $response = $this->patchJson(
            "/api/contests/materials/{$material->id}",
            [
                'file' => $newFile,
            ],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.original_filename', 'new.pdf');

        $this->assertDatabaseHas('contest_materials', [
            'id' => $material->id,
            'original_filename' => 'new.pdf',
        ]);

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists(ContestMaterial::find($material->id)->file_path);
    }

    public function test_user_cannot_update_contest_material(): void
    {
        $material = ContestMaterial::factory()->create();

        $response = $this->patchJson(
            "/api/contests/materials/{$material->id}",
            [
                'title' => 'New Title',
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_admin_cannot_update_soft_deleted_contest_material(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $material = ContestMaterial::factory()->create(['contest_id' => $contest->id]);

        $response = $this->patchJson(
            "/api/contests/materials/{$material->id}",
            [
                'title' => 'New Title',
            ],
            $this->getAuthHeaders(Role::ADMIN->value)
        );

        $response->assertStatus(404);
    }
}
