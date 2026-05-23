<?php

namespace Tests\Feature\Lesson;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateLessonUploadUrlTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /lessons/upload-url
    // -------------------------

    public function test_admin_can_generate_upload_url_with_custom_valid_extension(): void
    {
        Storage::shouldReceive('disk')->with('s3_private')->once()->andReturnSelf();
        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^lesson-resources\/[a-f0-9\-]+\.mp4$/', $path) === 1;
            })
            ->andReturn('https://s3-fake-url.com/signed-url-mp4');

        $response = $this->postJson(
            "/api/lessons/upload-url",
            ['extension' => 'mp4'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200);
    }

    public function test_generation_fails_with_invalid_or_dangerous_extension(): void
    {
        Storage::spy();

        $response = $this->postJson(
            "/api/lessons/upload-url",
            ['extension' => 'php'],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422);

        Storage::shouldNotHaveReceived('temporaryUploadUrl');
    }

    public function test_unauthenticated_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/lessons/upload-url");

        $response->assertStatus(403);
    }

    public function test_unauthorized_request_is_rejected_by_gateway(): void
    {
        $response = $this->postJson("/api/lessons/upload-url", ['extension' => 'pdf'], $this->getAuthHeaders(Role::USER->value));

        $response->assertStatus(403);
    }
}