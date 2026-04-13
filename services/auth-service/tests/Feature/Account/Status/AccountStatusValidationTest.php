<?php

namespace Tests\Feature\Account\Status;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountStatusValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // PATCH /accounts/{account}/status
    // -------------------------

    private function adminHeaders(): array
    {
        return [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => fake()->uuid(),
        ];
    }

    public function test_update_status_fails_without_gateway_headers()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
        ]);

        $response->assertStatus(403);
    }

    public function test_update_status_fails_for_non_admin_user()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
        ], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => fake()->uuid(),
        ]);

        $response->assertStatus(403);
    }

    public function test_update_status_fails_with_invalid_role_header()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
        ], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => 'superadmin',
            'X-Session-Id' => fake()->uuid(),
        ]);

        $response->assertStatus(403);
    }

    public function test_update_status_fails_for_nonexistent_account()
    {
        $response = $this->patchJson('/api/accounts/' . fake()->uuid() . '/status', [
            'is_active' => false,
        ], $this->adminHeaders());

        $response->assertStatus(404);
    }

    public function test_update_status_validates_is_active_required()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [], $this->adminHeaders());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'type',
                    'message',
                    'details' => ['is_active'],
                ],
            ]);
    }

    public function test_update_status_validates_is_active_must_be_boolean()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => 'not-a-boolean',
        ], $this->adminHeaders());

        $response->assertStatus(422);
    }

    public function test_update_status_validates_deactivation_reason_max_length()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
            'deactivation_reason' => str_repeat('a', 256),
        ], $this->adminHeaders());

        $response->assertStatus(422);
    }
}
