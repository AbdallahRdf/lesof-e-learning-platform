<?php

namespace Tests\Feature\BankTransfer;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GetJustificationUploadUrlTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // POST /api/payments/bank-transfer/upload-url
    // -------------------------------------------------------

    public function test_authenticated_user_can_get_upload_url_with_default_extension(): void
    {
        Storage::shouldReceive('disk')
            ->with('s3')
            ->once()
            ->andReturnSelf();

        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^bank-transfers\/[a-f0-9\-]+\.jpg$/', $path) === 1;
            })
            ->andReturn('https://s3-fake.com/signed-upload-url');

        $response = $this->postJson(
            '/api/payments/bank-transfer/upload-url',
            [
                'extension' => 'jpg',
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(200)
            ->assertJson(['upload_url' => 'https://s3-fake.com/signed-upload-url'])
            ->assertJsonStructure(['upload_url', 'path']);
    }

    public function test_authenticated_user_can_request_pdf_extension(): void
    {
        Storage::shouldReceive('disk')->with('s3')->once()->andReturnSelf();
        Storage::shouldReceive('temporaryUploadUrl')
            ->once()
            ->withArgs(function ($path, $expiration) {
                return preg_match('/^bank-transfers\/[a-f0-9\-]+\.pdf$/', $path) === 1;
            })
            ->andReturn('https://s3-fake.com/signed-upload-url-pdf');

        $response = $this->postJson(
            '/api/payments/bank-transfer/upload-url',
            [
                'extension' => 'pdf',
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(200);
    }

    public function test_invalid_extension_is_rejected(): void
    {
        Storage::spy();

        $response = $this->postJson(
            '/api/payments/bank-transfer/upload-url',
            [
                'extension' => 'php'
            ],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['extension']]]);

        Storage::shouldNotHaveReceived('temporaryUploadUrl');
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->postJson('/api/payments/bank-transfer/upload-url');

        $response->assertStatus(403);
    }
}
