<?php

namespace Tests\Feature\Contest;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateContestUploadUrlTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /contests/upload-url
    // -------------------------

    public function test_admin_can_generate_upload_url_with_default_extension(): void
    {
        Storage::shouldReceive('disk')
            ->with('s3_public')
            ->once()
            ->andReturnSelf();

        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                // Assert the path is built correctly and defaults to .jpg
                return preg_match('/^contest-covers\/[a-f0-9\-]+\.jpg$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url');

        $response = $this->postJson("/api/contests/upload-url", [], $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'upload_url' => 'https://s3-fake-url.com/signed-url',
            ])
            ->assertJsonStructure([
                'upload_url',
                'path'
            ]);
    }

    public function test_admin_can_generate_upload_url_with_custom_valid_extension(): void
    {
        Storage::shouldReceive('disk')->with('s3_public')->once()->andReturnSelf();
        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^contest-covers\/[a-f0-9\-]+\.webp$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url-webp');

        $response = $this->postJson(
            "/api/contests/upload-url",
            ['extension' => 'webp'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200);
    }

    public function test_generation_fails_with_invalid_or_dangerous_extension(): void
    {
        Storage::spy();

        $response = $this->postJson(
            "/api/contests/upload-url",
            ['extension' => 'php'],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422);

        Storage::shouldNotHaveReceived('temporaryUploadUrl');
    }

    public function test_unauthenticated_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/contests/upload-url");

        $response->assertStatus(403);
    }

    public function test_unauthorized_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/contests/upload-url", [], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}