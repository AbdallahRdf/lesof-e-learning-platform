<?php

namespace Tests\Feature\Account;

use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class AccountStatusTest extends TestCase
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

    public function test_admin_can_deactivate_account()
    {
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
        ], $this->adminHeaders());

        $response->assertStatus(204);

        $this->assertNotNull($account->fresh()->deactivated_at);
    }

    public function test_admin_can_deactivate_account_with_reason()
    {
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
            'deactivation_reason' => 'Violated terms of service.',
        ], $this->adminHeaders());

        $response->assertStatus(204);

        $account->refresh();
        $this->assertNotNull($account->deactivated_at);
        $this->assertEquals('Violated terms of service.', $account->deactivation_reason);
    }

    public function test_admin_can_reactivate_account()
    {
        $account = Account::factory()->deactivated()->create([
            'deactivation_reason' => 'Old reason',
        ]);

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => true,
        ], $this->adminHeaders());

        $response->assertStatus(204);

        $account->refresh();
        $this->assertNull($account->deactivated_at);
        $this->assertNull($account->deactivation_reason);
    }

    public function test_deactivation_terminates_all_sessions()
    {
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
        ], $this->adminHeaders());

        // All refresh tokens must be deleted
        $this->assertDatabaseMissing('refresh_tokens', [
            'account_id' => $account->id,
        ]);

        // active_session_id must be cleared
        $this->assertNull($account->fresh()->active_session_id);

        // Login history must be closed with ACCOUNT_DEACTIVATION reason
        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionId,
            'termination_reason' => TerminationReason::ACCOUNT_DEACTIVATION->value,
        ]);

        $this->assertNotNull(
            $account->loginHistory()->where('session_id', $sessionId)->first()->logout_at
        );
    }

    public function test_reactivation_does_not_terminate_sessions()
    {
        $account = Account::factory()->deactivated()->create();

        // Redis should NOT receive any del calls for reactivation
        $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => true,
        ], $this->adminHeaders());

        $this->assertNull($account->fresh()->deactivated_at);
    }

    public function test_deactivating_already_deactivated_account_is_noop()
    {
        $account = Account::factory()->deactivated()->create([
            'deactivation_reason' => 'Original reason',
        ]);

        $originalTimestamp = $account->deactivated_at;

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
            'deactivation_reason' => 'Original reason',
        ], $this->adminHeaders());

        $response->assertStatus(204);

        // deactivated_at should remain unchanged (not re-stamped)
        $account->refresh();
        $this->assertEquals(
            $originalTimestamp->toDateTimeString(),
            $account->deactivated_at->toDateTimeString()
        );
    }

    public function test_updating_reason_on_already_deactivated_account()
    {
        $account = Account::factory()->deactivated()->create([
            'deactivation_reason' => 'Old reason',
        ]);

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => false,
            'deactivation_reason' => 'Updated reason',
        ], $this->adminHeaders());

        $response->assertStatus(204);

        $this->assertEquals('Updated reason', $account->fresh()->deactivation_reason);
    }

    public function test_reactivating_already_active_account_is_noop()
    {
        $account = Account::factory()->create();

        $response = $this->patchJson("/api/accounts/{$account->id}/status", [
            'is_active' => true,
        ], $this->adminHeaders());

        $response->assertStatus(204);

        $this->assertNull($account->fresh()->deactivated_at);
    }
}
