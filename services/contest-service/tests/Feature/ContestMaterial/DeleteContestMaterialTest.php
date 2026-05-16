<?php

namespace Tests\Feature\ContestMaterial;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteContestMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_contest_material(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('doc.pdf', 100);
        $path = $file->store('pdfs', 'local');

        $material = ContestMaterial::factory()->create(['file_path' => $path]);

        $response = $this->deleteJson(
            "/api/contests/materials/{$material->id}",
            [],
            $this->getAuthHeaders()
        );

        $response->assertStatus(204);

        $this->assertDatabaseMissing('contest_materials', [
            'id' => $material->id,
        ]);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_user_cannot_delete_contest_material(): void
    {
        $material = ContestMaterial::factory()->create();

        $response = $this->deleteJson(
            "/api/contests/materials/{$material->id}",
            [],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_admin_cannot_delete_material_of_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();
        $material = ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => 'pdfs/test.pdf'
        ]);

        $response = $this->deleteJson(
            "/api/contests/materials/{$material->id}",
            [],
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }
}
