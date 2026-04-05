<?php

namespace Tests\Feature\Auth\Registration;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Str;
use Tests\TestCase;

class UserRegistrationTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/register
    // -------------------------

    public function test_user_can_register_successfully_and_sync_with_profile_service(): void
    {
        $userPayload = [
            'id' => Str::uuid7(),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '123456789',
        ];

        Http::fake(['*' => Http::response($userPayload, 201)]);

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                Mockery::pattern('/^session:/'),
                Mockery::type('float'),
                Mockery::type('string')
            );

        unset($userPayload['id']);

        $payload = [
            ...$userPayload,
            'email' => 'test@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        // check reponse
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['access_token', 'user']
            ])
            ->assertCookie('refresh_token');

        // check data integrity 
        $this->assertDatabaseHas('accounts', [
            'email' => $payload['email'],
        ]);

        $account = Account::where('email', $payload['email'])->first();

        $this->assertNotEquals($payload['password'], $account->password_hash);

        $this->assertDatabaseHas('refresh_tokens', [
            'session_id' => $account->active_session_id,
        ]);

        $this->assertDatabaseHas('login_history', [
            'session_id' => $account->active_session_id,
        ]);
    }

    public function test_registration_continues_when_redis_is_down(): void
    {
        $userPayload = [
            'id' => Str::uuid7(),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '123456789',
        ];

        Http::fake(['*' => Http::response($userPayload, 201)]);

        Redis::shouldReceive('setex')
            ->andThrow(new \Exception('Redis Down'));

        unset($userPayload['id']);

        $response = $this->postJson('/api/auth/register', [
            ...$userPayload,
            'email' => 'test@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('accounts', ['email' => 'test@ceres.com']);
    }

    public function test_registration_sends_correct_data_to_user_service()
    {
        $userPayload = [
            'id' => Str::uuid7(),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '123456789',
        ];

        Http::fake(['*' => Http::response($userPayload, 201)]);
        Redis::spy();

        unset($userPayload['id']);

        $this->postJson('/api/auth/register', [
            ...$userPayload,
            'email' => 'test@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        Http::assertSent(fn($request) => $request['first_name'] === $userPayload['first_name'] &&
            $request['last_name'] === $userPayload['last_name'] &&
            $request['phone'] === $userPayload['phone'] &&
            $request->url() === config('services.user-service.url') . "/api/users");
    }

    public function test_registration_rolls_back_on_user_service_failure()
    {
        Http::fake([
            '*' => Http::response([], 500)
        ]);

        $payload = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '123456789',
            'email' => 'fail@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(502); // bad gateway

        $this->assertDatabaseMissing('accounts', ['email' => $payload['email']]);
    }

    public function test_registration_rolls_back_on_user_service_unavailable()
    {
        Http::fake([
            '*' => fn() => throw new ConnectionException('Simulated network timeout or DNS failure.')
        ]);

        $payload = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '123456789',
            'email' => 'fail@ceres.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(503); // service unavailable

        $this->assertDatabaseMissing('accounts', ['email' => $payload['email']]);
    }
}
