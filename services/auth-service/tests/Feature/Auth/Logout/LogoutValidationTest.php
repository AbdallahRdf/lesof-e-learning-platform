<?php

namespace Tests\Feature\Auth\Logout;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutValidationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /auth/logout
    // -------------------------

    public function test_logout_fails_without_any_gateway_headers()
    {
        $response = $this->deleteJson('/api/auth/logout');

        $response->assertStatus(403);
    }

    public function test_logout_fails_without_user_id_header()
    {
        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertStatus(403);
    }

    public function test_logout_fails_without_user_role_header()
    {
        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertStatus(403);
    }

    public function test_logout_fails_without_session_id_header()
    {
        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_logout_fails_for_nonexistent_account()
    {
        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => fake()->uuid(),
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => fake()->uuid(),
        ]);

        $response->assertStatus(404);
    }
}
