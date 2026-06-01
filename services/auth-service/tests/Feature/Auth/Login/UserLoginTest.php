<?php

namespace Tests\Feature\Auth\Login;

use App\Enums\TerminationReason;
use App\Models\Account;
use App\Models\RefreshToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserLoginTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();

        $userPayload = [
            'data' => [
                'id' => Str::uuid7(),
                'first_name' => 'John',
                'last_name' => 'Doe',
                'phone' => '123456789',
            ]
        ];

        Http::fake(['*' => Http::response($userPayload, 200)]);
    }

    // -------------------------
    // POST /auth/login
    // -------------------------

    public function test_user_can_login()
    {
        $account = Account::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['access_token']
            ])
            ->assertCookie('refresh_token');

        // Session key must exist in Redis
        $sessionId = $account->fresh()->active_session_id;
        $this->assertNotNull(Redis::get("session:{$sessionId}"));
    }

    public function test_user_second_login_kills_first_session()
    {
        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        // Seed the old session in Redis so we can verify it gets cleaned up
        Redis::setex("session:{$oldSessionId}", 3600, 'old-metadata');

        $hashedRefreshToken = hash('sha256', Str::random(64));

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => $hashedRefreshToken,
            'session_id' => $oldSessionId,
            'expires_at' => now()->addSeconds(config('jwt.refresh_ttl') * 60)
        ]);

        $account->loginHistory()->create([
            'session_id' => $oldSessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => $hashedRefreshToken,
        ]);

        $this->assertDatabaseHas('login_history', [
            'session_id' => $oldSessionId,
            'termination_reason' => TerminationReason::FORCED_LOGIN->value
        ]);

        // Old session key must not exist in Redis
        $this->assertNull(Redis::get("session:{$oldSessionId}"));

        // New session key must exist in Redis
        $newSessionId = $account->fresh()->active_session_id;
        $this->assertNotNull(Redis::get("session:{$newSessionId}"));
    }

    public function test_user_login_with_existing_cookie_marks_history_as_overwritten()
    {
        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        $rawToken = Str::random(64);

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $oldSessionId
        ]);

        $account->loginHistory()->create([
            'session_id' => $oldSessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $response = $this->call('POST', '/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ], ['refresh_token' => $rawToken]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => hash('sha256', $rawToken),
        ]);

        $this->assertDatabaseHas('login_history', [
            'session_id' => $oldSessionId,
            'termination_reason' => TerminationReason::OVERWRITTEN->value
        ]);
    }

    public function test_user_login_with_expired_cookie_marks_history_as_expired()
    {
        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        $rawToken = Str::random(64);

        RefreshToken::factory()->create([
            'account_id' => $account->id,
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $oldSessionId,
            'expires_at' => now()->subDays(7)
        ]);

        $account->loginHistory()->create([
            'session_id' => $oldSessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        $response = $this->call('POST', '/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ], ['refresh_token' => $rawToken]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('refresh_tokens', [
            'token_hash' => hash('sha256', $rawToken),
        ]);

        $this->assertDatabaseHas('login_history', [
            'session_id' => $oldSessionId,
            'termination_reason' => TerminationReason::EXPIRED->value
        ]);
    }
}
