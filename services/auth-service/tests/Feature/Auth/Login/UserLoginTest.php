<?php

namespace Tests\Feature\Auth\Login;

use App\Enums\TerminationReason;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class UserLoginTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/login
    // -------------------------

    public function test_user_can_login()
    {
        Redis::shouldReceive('setex')
            ->once()
            ->with(
                Mockery::pattern('/^session:/'),
                Mockery::type('int'),
                Mockery::type('string')
            );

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
    }

    public function test_user_second_login_kills_first_session()
    {
        Redis::shouldReceive('setex')
            ->once()
            ->with(
                Mockery::pattern('/^session:/'),
                Mockery::type('int'),
                Mockery::type('string')
            );

        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        $hashedRefreshToken = hash('sha256', Str::random(64));

        $account->refreshTokens()->create([
            'token_hash' => $hashedRefreshToken,
            'session_id' => $oldSessionId,
            'expires_at' => now()->addSeconds(config('jwt.refresh_ttl') * 60),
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
    }

    public function test_user_login_with_existing_cookie_marks_history_as_overwritten()
    {
        Redis::shouldReceive('setex')
            ->once()
            ->with(
                Mockery::pattern('/^session:/'),
                Mockery::type('int'),
                Mockery::type('string')
            );

        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $oldSessionId,
            'expires_at' => now()->addDays(7),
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
        Redis::shouldReceive('setex')
            ->once()
            ->with(
                Mockery::pattern('/^session:/'),
                Mockery::type('int'),
                Mockery::type('string')
            );

        $account = Account::factory()->withActiveSession()->create();
        $oldSessionId = $account->active_session_id;

        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $oldSessionId,
            'expires_at' => now()->subDays(7),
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

    public function test_user_can_still_login_if_redis_is_down()
    {
        Redis::shouldReceive('setex')->andThrow(new \Exception('Redis connection refused'));

        $account = Account::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $account->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['access_token']])
            ->assertCookie('refresh_token');

        $this->assertNotNull($account->fresh()->active_session_id);
    }
}
