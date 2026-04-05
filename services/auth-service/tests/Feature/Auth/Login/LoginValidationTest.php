<?php

namespace Tests\Feature\Auth\Login;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/login
    // -------------------------

    public function test_login_validates_required_fields()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => '',
            'password' => '',
        ]);

        $response->assertStatus(422);
    }

    public function test_login_validates_malformed_email()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'malformed-email',
            'password' => 'password',
        ]);

        $response->assertStatus(422);
    }

    public function test_login_validates_wrong_password()
    {
        $account = Account::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $account->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401);
    }

    public function test_login_validates_wrong_email()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'fake@ceres.com',
            'password' => 'password',
        ]);

        $response->assertStatus(401);
    }

    public function test_login_fails_for_deactivated_account()
    {
        $account = Account::factory()->deactivated()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ]);

        $response->assertStatus(403);
    }
}