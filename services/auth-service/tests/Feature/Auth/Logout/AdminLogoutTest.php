<?php

namespace Tests\Feature\Auth\Logout;

use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminLogoutTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /auth/logout
    // -------------------------

    public function test_admin_can_logout()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $sessionId = $account->active_session_id;

        // Seed session in Redis
        Redis::setex("session:{$sessionId}", 3600, 'metadata');
        Redis::sadd("account:{$account->id}:sessions", $sessionId);

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => $sessionId,
        ]);

        $response->assertStatus(204);

        // Session must be purged from Redis
        $this->assertNull(Redis::get("session:{$sessionId}"));
        $this->assertFalse(Redis::sismember("account:{$account->id}:sessions", $sessionId));
    }

    public function test_admin_logout_deletes_only_the_sessions_refresh_token()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();

        $sessionIdA = $account->active_session_id;
        $sessionIdB = fake()->uuid();

        // Seed both sessions in Redis
        Redis::setex("session:{$sessionIdA}", 3600, 'metadata-a');
        Redis::setex("session:{$sessionIdB}", 3600, 'metadata-b');
        Redis::sadd("account:{$account->id}:sessions", $sessionIdA, $sessionIdB);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => $sessionIdA,
            'expires_at' => now()->addDays(7),
        ]);

        $tokenHashB = hash('sha256', Str::random(64));
        $account->refreshTokens()->create([
            'token_hash' => $tokenHashB,
            'session_id' => $sessionIdB,
            'expires_at' => now()->addDays(7),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => $sessionIdA,
        ]);

        // Session A's token must be gone
        $this->assertDatabaseMissing('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionIdA,
        ]);

        // Session B's token must still exist
        $this->assertDatabaseHas('refresh_tokens', [
            'token_hash' => $tokenHashB,
            'session_id' => $sessionIdB,
        ]);

        // Session A must be purged from Redis, session B must remain
        $this->assertNull(Redis::get("session:{$sessionIdA}"));
        $this->assertNotNull(Redis::get("session:{$sessionIdB}"));
        $this->assertFalse(Redis::sismember("account:{$account->id}:sessions", $sessionIdA));
        $this->assertTrue(Redis::sismember("account:{$account->id}:sessions", $sessionIdB));
    }

    public function test_admin_logout_closes_login_history_with_logout_reason()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $sessionId = $account->active_session_id;

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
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

    public function test_admin_logout_clears_active_session_id_when_it_matches()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $sessionId = $account->active_session_id;

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => $sessionId,
        ]);

        $this->assertNull($account->fresh()->active_session_id);
    }

    public function test_admin_logout_does_not_clear_active_session_id_when_it_differs()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();
        $currentActiveSessionId = $account->active_session_id;

        // Logging out of an older session that is NOT the current active one
        $oldSessionId = fake()->uuid();

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', Str::random(64)),
            'session_id' => $oldSessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $account->loginHistory()->create([
            'session_id' => $oldSessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => $oldSessionId,
        ]);

        // active_session_id should remain unchanged
        $this->assertEquals($currentActiveSessionId, $account->fresh()->active_session_id);
    }

    public function test_admin_logout_does_not_affect_other_sessions_history()
    {
        $account = Account::factory()->withActiveSession()->admin()->create();

        $sessionIdA = $account->active_session_id;
        $sessionIdB = fake()->uuid();

        $account->loginHistory()->create([
            'session_id' => $sessionIdA,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $account->loginHistory()->create([
            'session_id' => $sessionIdB,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::ADMIN->value,
            'X-Session-Id' => $sessionIdA,
        ]);

        // Session A should be closed
        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionIdA,
            'termination_reason' => TerminationReason::LOGOUT->value,
        ]);

        // Session B should remain open
        $this->assertDatabaseHas('login_history', [
            'session_id' => $sessionIdB,
            'termination_reason' => null,
        ]);
    }
}
