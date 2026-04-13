<?php

namespace Tests\Feature\Account\Deletion;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /accounts/{account}
    // -------------------------

    private function adminHeaders(): array
    {
        return [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => fake()->uuid(),
        ];
    }

    public function test_account_deletion_fails_without_gateway_headers()
    {
        $account = Account::factory()->create();

        $response = $this->deleteJson("/api/accounts/{$account->id}");

        $response->assertStatus(403);
    }

    public function test_account_deletion_fails_for_non_owners_non_admins()
    {
        $account = Account::factory()->create();

        $response = $this->deleteJson("/api/accounts/{$account->id}", [], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => fake()->uuid(),
        ]);

        $response->assertStatus(403);
    }

    public function test_account_deletion_fails_for_nonexistent_accounts()
    {
        $response = $this->deleteJson('/api/accounts/' . fake()->uuid(), [], $this->adminHeaders());

        $response->assertStatus(404);
    }
}
