<?php

namespace Tests\Feature\Auth\ForgotPassword;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForgotPasswordValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/forgot-password
    // -------------------------

    public function test_forgot_password_validates_required_email()
    {
        $response = $this->postJson('/api/auth/forgot-password', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                    'details' => ['email'],
                ],
            ]);
    }

    public function test_forgot_password_validates_malformed_email()
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertStatus(422);
    }

    public function test_forgot_password_validates_email_must_be_string()
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 12345,
        ]);

        $response->assertStatus(422);
    }
}
