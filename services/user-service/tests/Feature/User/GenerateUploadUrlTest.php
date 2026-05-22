<?php

namespace Tests\Feature\User;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateUploadUrlTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /users/upload-url
    // -------------------------

    public function test_user_can_generate_upload_url_with_default_extension(): void
    {
        $fakeUser = User::factory()->create();

        Storage::shouldReceive('disk')
            ->with('s3')
            ->once()
            ->andReturnSelf();

        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                // Assert the path is built correctly and defaults to .jpg
                return preg_match('/^users\/avatars\/[a-f0-9\-]+\.jpg$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url');

        $response = $this->postJson(
            "/api/users/upload-url",
            [], // No payload, should default to jpg
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(200)
            ->assertJson([
                'upload_url' => 'https://s3-fake-url.com/signed-url',
            ])
            ->assertJsonStructure([
                'upload_url',
                'path'
            ]);
    }

    public function test_user_can_generate_upload_url_with_custom_valid_extension(): void
    {
        $fakeUser = User::factory()->create();

        Storage::shouldReceive('disk')->with('s3')->once()->andReturnSelf();
        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^users\/avatars\/[a-f0-9\-]+\.webp$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url-webp');

        $response = $this->postJson(
            "/api/users/upload-url",
            ['extension' => 'webp'],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(200);
    }

    public function test_generation_fails_with_invalid_or_dangerous_extension(): void
    {
        $fakeUser = User::factory()->create();

        Storage::spy();

        $response = $this->postJson(
            "/api/users/upload-url",
            ['extension' => 'php'],
            [
                'x-user-id' => $fakeUser->id,
                'x-user-role' => Role::USER->value,
            ]
        );

        $response->assertStatus(422);

        Storage::shouldNotHaveReceived('temporaryUploadUrl');
    }

    public function test_unauthenticated_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/users/upload-url");

        $response->assertStatus(403);
    }
}