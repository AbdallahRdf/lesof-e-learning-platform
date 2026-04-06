<?php

namespace Tests\Feature\Auth\Logout;

use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class UserLogoutTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // DELETE /auth/logout
    // -------------------------

    public function test_user_can_logout()
    {
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertStatus(204);
    }

    public function test_user_logout_deletes_refresh_token_for_session()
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
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();
        $sessionId = $account->active_session_id;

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
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();

        $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $this->assertNull($account->fresh()->active_session_id);
    }

    public function test_user_logout_clears_refresh_token_cookie()
    {
        Redis::shouldReceive('del')
            ->once()
            ->with(Mockery::pattern('/^session:/'));

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertCookie('refresh_token', null);
    }

    public function test_user_logout_succeeds_even_if_redis_is_down()
    {
        Redis::shouldReceive('del')
            ->andThrow(new \Exception('Redis connection refused'));

        $account = Account::factory()->withActiveSession()->create();

        $response = $this->deleteJson('/api/auth/logout', [], [
            'X-User-Id' => $account->id,
            'X-User-Role' => Role::USER->value,
            'X-Session-Id' => $account->active_session_id,
        ]);

        $response->assertStatus(204);

        $this->assertNull($account->fresh()->active_session_id);
    }
}
