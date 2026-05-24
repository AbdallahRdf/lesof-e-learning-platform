<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use \Illuminate\Support\Facades\Storage;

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
        Storage::fake('s3_private');

        $contest = Contest::factory()->softDeleted()->create();


        $path1 = 'contest-materials/file1.pdf';
        $path2 = 'contest-materials/file2.pdf';

        Storage::disk('s3_private')->put($path1, 'dummy content');
        Storage::disk('s3_private')->put($path2, 'dummy content');


        ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => $path1,
        ]);

        ContestMaterial::factory()->create([
            'contest_id' => $contest->id,
            'file_path' => $path2,
        ]);

        Storage::disk('s3_private')->assertExists($path1);
        Storage::disk('s3_private')->assertExists($path2);

        $response = $this->deleteJson("/api/contests/{$contest->slug}/force", [], $this->getAuthHeaders());

        $response->assertStatus(204);

        $this->assertDatabaseMissing('contests', [
            'id' => $contest->id,
        ]);

        Storage::disk('s3_private')->assertMissing($path1);
        Storage::disk('s3_private')->assertMissing($path2);
    }
}
