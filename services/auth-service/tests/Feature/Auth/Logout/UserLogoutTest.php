<?php

namespace Tests\Feature\Auth\Logout;

use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserLogoutTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /auth/logout
    // -------------------------

    public function test_user_can_logout()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        // Seed session in Redis
        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $response->assertStatus(204);
    }

    public function test_user_logout_deletes_refresh_token_for_session()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $this->assertDatabaseMissing('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionId,
        ]);
    }

    public function test_user_logout_closes_login_history_with_logout_reason()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionId,
            'termination_reason' => TerminationReason::LOGOUT->value,
        ]);

        $this->assertNotNull(
            $account->loginHistory()->where('session_id', $sessionId)->first()->logout_at
        );
    }

    public function test_user_logout_clears_active_session_id()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $this->assertNull($account->fresh()->active_session_id);
    }

    public function test_user_logout_deletes_redis_session_key()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        Redis::setex("session:{$sessionId}", 3600, 'metadata');
        $this->assertNotNull(Redis::get("session:{$sessionId}"));

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $this->assertNull(Redis::get("session:{$sessionId}"));
    }

    public function test_user_logout_clears_refresh_token_cookie()
    {
        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

        Redis::setex("session:{$sessionId}", 3600, 'metadata');

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $sessionId,
        ]);

        $response->assertCookie('refresh_token', null);
    }
}
