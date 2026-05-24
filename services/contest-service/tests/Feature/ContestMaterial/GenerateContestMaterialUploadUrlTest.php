<?php

namespace Tests\Feature\Lesson;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateContestMaterialUploadUrlTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /contest-materials/upload-url
    // -------------------------

    public function test_admin_can_generate_upload_url(): void
    {
        Storage::shouldReceive('disk')->with('s3_private')->once()->andReturnSelf();
        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^contest-materials\/[a-f0-9\-]+\.pdf$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url-pdf');

        $response = $this->postJson(
            "/api/contests/materials/upload-url",
            [],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200);
    }

    public function test_unauthenticated_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/contests/materials/upload-url");

        $response->assertStatus(403);
    }

    public function test_unauthorized_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/contests/materials/upload-url", ['extension' => 'pdf'], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}