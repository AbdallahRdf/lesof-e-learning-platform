<?php

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class GetAnAccountsEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_service_can_get_an_account_email(): void
    {
        $account = Account::factory()->create();

        $response = $this->getJson("/api/accounts/{$account->id}", [
            'x-internal-service-token' => config('services.internal.token'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $account->email);
    }

    public function test_get_account_email_fails_without_the_internal_service_token_header(): void
    {
        $account = Account::factory()->create();

        $response = $this->getJson("/api/accounts/{$account->id}");

        $response->assertStatus(403);
    }

    public function test_get_account_email_fails_with_an_invalid_internal_service_token_value(): void
    {
        $account = Account::factory()->create();

        $response = $this->getJson("/api/accounts/{$account->id}", [
            'x-internal-service-token' => 'invalid-token',
        ]);

        $response->assertStatus(403);
    }

    public function test_get_account_email_fails_when_the_account_is_soft_deleted(): void
    {
        $account = Account::factory()->softDeleted()->create();

        $response = $this->getJson("/api/accounts/{$account->id}", [
            'x-internal-service-token' => config('services.internal.token'),
        ]);

        $response->assertStatus(404);
    }

    public function test_get_account_email_fails_when_the_account_does_not_exist(): void
    {
        $fakeAccountId = fake()->uuid();
        $response = $this->getJson("/api/accounts/{$fakeAccountId}", [
            'x-internal-service-token' => config('services.internal.token'),
        ]);

        $response->assertStatus(404);
    }
}
