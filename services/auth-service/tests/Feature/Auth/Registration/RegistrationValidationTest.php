<?php

namespace Tests\Feature\Auth\Registration;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/register
    // -------------------------

    public function test_registration_requires_unique_email()
    {
        $fakeAccount = Account::factory()->create();

        $response = $this->postJson('/api/auth/register', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '123456789',
            'email' => $fakeAccount->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422);
    }

    public function test_registration_validates_required_fields()
    {
        $response = $this->postJson('/api/auth/register');

        $response->assertStatus(422)->assertJsonStructure([
            'error' => [
                'code',
                'type',
                'message',
                'details' => [
                    'first_name',
                    'last_name',
                    'phone',
                    'email',
                    'password',
                ]
            ]
        ]);
    }

    public function test_registration_validates_password_confirmation()
    {
        $response = $this->postJson('/api/auth/register', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '123456789',
            'email' => 'fail@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Pazzword124?',
        ]);

        $response->assertStatus(422);
    }

    public function test_registration_validates_required_fields_data_types()
    {
        $response = $this->postJson('/api/auth/register', [
            'first_name' => 07,
            'last_name' => 'Doe',
            'phone' => 123456789,
            'email' => 'fail@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422);
    }
}
