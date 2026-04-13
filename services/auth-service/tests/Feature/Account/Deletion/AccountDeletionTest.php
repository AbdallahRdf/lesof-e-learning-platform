<?php

namespace Tests\Feature\Account\Deletion;

use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Jobs\AccountDeleted;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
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

    public function test_admin_can_delete_account()
    {
        Queue::fake();

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson("/api/accounts/{$account->id}", [], $this->adminHeaders());

        $response->assertStatus(204);

        $this->assertNotNull($account->fresh()->deleted_at);
    }

    public function test_user_can_delete_his_account()
    {
        Queue::fake();

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson("/api/accounts/{$account->id}", [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertStatus(204);

        $this->assertNotNull($account->fresh()->deleted_at);
    }

    public function test_deletion_dispatches_account_deleted_event()
    {
        Queue::fake();

        $account = Account::factory()->withActiveSession()->create();
        $accountId = $account->id;

        $response = $this->deleteJson("/api/accounts/{$account->id}", [], $this->adminHeaders());

        $response->assertStatus(204);

        Queue::assertPushed(AccountDeleted::class, fn($job) => $job->accountId === $accountId);
    }

    public function test_deletion_terminates_all_sessions()
    {
        Queue::fake();

        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        // Seed session in Redis
        Redis::setex("session:{$sessionId}", 3600, 'metadata');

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

        $this->deleteJson("/api/accounts/{$account->id}", [], $this->adminHeaders());

        // All refresh tokens must be deleted
        $this->assertDatabaseMissing('refresh_tokens', [
            'account_id' => $account->id,
        ]);

        // active_session_id must be cleared
        $this->assertNull($account->fresh()->active_session_id);

        // Login history must be closed with ACCOUNT_DEACTIVATION reason
        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionId,
            'termination_reason' => TerminationReason::ACCOUNT_DELETION->value,
        ]);

        $this->assertNotNull(
            $account->loginHistory()->where('session_id', $sessionId)->first()->logout_at
        );

        // Session must be purged from Redis
        $this->assertNull(Redis::get("session:{$sessionId}"));
    }

    public function test_deleting_already_deleted_account_fails()
    {
        $account = Account::factory()->deleted()->create();

        $response = $this->deleteJson("/api/accounts/{$account->id}", [], $this->adminHeaders());

        $response->assertStatus(404);
    }
}
