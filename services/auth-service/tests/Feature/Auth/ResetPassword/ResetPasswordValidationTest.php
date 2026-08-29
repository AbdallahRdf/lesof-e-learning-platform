<?php

namespace Tests\Feature\Auth\ResetPassword;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetPasswordValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/reset-password
    // -------------------------

    public function test_reset_password_validates_required_fields()
    {
        $response = $this->postJson('/api/auth/reset-password', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                    'details' => ['email', 'password', 'token'],
                ],
            ]);
    }

    public function test_reset_password_validates_malformed_email()
    {
        $response = $this->postJson('/api/auth/reset-password', [
            'email' => 'not-an-email',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'token' => 'some-token',
        ]);

        $response->assertStatus(422);
    }

    public function test_reset_password_validates_password_confirmation()
    {
        $response = $this->postJson('/api/auth/reset-password', [
            'email' => 'user@lesof.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'MismatchedPassword!',
            'token' => 'some-token',
        ]);

        $response->assertStatus(422);
    }

    public function test_reset_password_validates_password_minimum_length()
    {
        $response = $this->postJson('/api/auth/reset-password', [
            'email' => 'user@lesof.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'token' => 'some-token',
        ]);

        $response->assertStatus(422);
    }

    public function test_reset_password_validates_token_is_required()
    {
        $response = $this->postJson('/api/auth/reset-password', [
            'email' => 'user@lesof.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(422);
    }
}
