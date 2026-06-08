<?php

namespace Tests\Feature\CompanyBankAccount;

use App\Enums\Role;
use App\Models\CompanyBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCompanyBankAccountTest extends TestCase
{
    use RefreshDatabase;

    private function getValidPayload(array $overrides = []): array
    {
        return array_merge([
            'bank_name' => 'Attijariwafa Bank',
            'account_holder' => 'CERES Académie SARL',
            'iban' => fake()->iban('MA'),
            'swift_bic' => 'BCMAMAMC',
        ], $overrides);
    }

    // -------------------------------------------------------
    // POST /api/admin/company-bank-accounts
    // -------------------------------------------------------

    public function test_admin_can_create_a_company_bank_account(): void
    {
        $payload = $this->getValidPayload();

        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $payload,
            $this->getAuthHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.bank_name', $payload['bank_name'])
            ->assertJsonPath('data.account_holder', $payload['account_holder'])
            ->assertJsonPath('data.iban', $payload['iban'])
            ->assertJsonPath('data.swift_bic', $payload['swift_bic'])
            ->assertJsonPath('data.is_active', true)
            ->assertJsonStructure([
                'data' => ['id', 'bank_name', 'account_holder', 'iban', 'swift_bic', 'is_active', 'created_at'],
            ]);

        $this->assertDatabaseHas('company_bank_accounts', [
            'bank_name' => $payload['bank_name'],
            'account_holder' => $payload['account_holder'],
            'iban' => $payload['iban'],
        ]);
    }

    public function test_swift_bic_is_optional(): void
    {
        $payload = $this->getValidPayload();
        unset($payload['swift_bic']);

        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $payload,
            $this->getAuthHeaders()
        );

        $response->assertStatus(201);
    }

    public function test_creation_requires_all_mandatory_fields(): void
    {
        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            [],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => [
                        'bank_name',
                        'account_holder',
                        'iban',
                    ],
                ],
            ]);
    }

    public function test_iban_must_be_unique(): void
    {
        $existing = CompanyBankAccount::factory()->create();

        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $this->getValidPayload(['iban' => $existing->iban]),
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['iban']]]);
    }

    public function test_iban_must_respect_length_constraints(): void
    {
        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $this->getValidPayload(['iban' => 'SHORT']),
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['iban']]]);
    }

    public function test_user_cannot_create_a_company_bank_account(): void
    {
        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $this->getValidPayload(),
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->postJson(
            '/api/admin/company-bank-accounts',
            $this->getValidPayload()
        );

        $response->assertStatus(403);
    }
}
