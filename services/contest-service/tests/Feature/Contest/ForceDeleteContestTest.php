<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use \Illuminate\Support\Facades\Storage;
use \Illuminate\Http\UploadedFile;


class ForceDeleteContestTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /api/contests/{contest}/force
    // -------------------------

    public function test_admin_can_force_delete_a_deleted_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('contests', [
            'id' => $contest->id,
        ]);
    }

    public function test_user_cannot_force_delete_a_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);

        $this->assertSoftDeleted('contests', [
            'id' => $contest->id,
        ]);
    }

    public function test_unauthenticated_request_cannot_force_delete_a_contest(): void
    {
        $contest = Contest::factory()->softDeleted()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force");

        $response->assertStatus(403);
    }

    public function test_cannot_force_delete_non_soft_deleted_contest(): void
    {
        $contest = Contest::factory()->create();

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(404);
    }

    public function test_force_deleting_contest_deletes_its_local_materials(): void
    {
        Storage::fake('local');

        $contest = Contest::factory()->softDeleted()->create();

        $file1 = UploadedFile::fake()->create('video.mp4', 1000);
        $file2 = UploadedFile::fake()->create('document.pdf', 500);

        $path1 = $file1->store('lessons/videos', 'local');
        $path2 = $file2->store('lessons/pdfs', 'local');

        ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => $path1,
        ]);

        ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => $path2,
        ]);

        Storage::disk('local')->assertExists($path1);
        Storage::disk('local')->assertExists($path2);

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('contests', [
            'id' => $contest->id,
        ]);

        Storage::disk('local')->assertMissing($path1);
        Storage::disk('local')->assertMissing($path2);
    }
}
