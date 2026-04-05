<?php

namespace Tests\Feature\Auth\Refresh;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserRefreshTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/refresh
    // -------------------------

    public function test_user_can_refresh_token()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['access_token']
            ])
            ->assertCookie('refresh_token');
    }

    public function test_refresh_rotates_token()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);
        $oldHash = hash('sha256', $rawToken);
        $sessionId = $account->active_session_id;

        $account->refreshTokens()->create([
            'token_hash' => $oldHash,
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(200);

        // Old token must be deleted
        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => $oldHash,
        ]);

        // A new token must exist for the same session
        $this->assertDatabaseHas('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionId,
        ]);
    }

    public function test_refresh_preserves_session_id()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);
        $sessionId = $account->active_session_id;

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        $response->assertStatus(200);

        // Session ID on the account must not change
        $this->assertEquals($sessionId, $account->fresh()->active_session_id);

        // New refresh token must carry the same session_id
        $this->assertDatabaseHas('refresh_tokens', [
            'account_id' => $account->id,
            'session_id' => $sessionId,
        ]);
    }

    public function test_refresh_does_not_create_new_login_history()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);
        $sessionId = $account->active_session_id;

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $sessionId,
            'expires_at' => now()->addDays(7),
        ]);

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $historyCountBefore = $account->loginHistory()->count();

        $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);

        // Refresh should NOT create new login_history records
        $this->assertEquals($historyCountBefore, $account->loginHistory()->count());
    }

    public function test_old_refresh_token_cannot_be_reused_after_rotation()
    {
        $account = Account::factory()->withActiveSession()->create();
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => now()->addDays(7),
        ]);

        // First refresh — should succeed
        $firstResponse = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);
        $firstResponse->assertStatus(200);

        // Second refresh with the same token — should fail
        $secondResponse = $this->call('POST', '/api/auth/refresh', [], ['refresh_token' => $rawToken]);
        $secondResponse->assertStatus(401);
    }
}
