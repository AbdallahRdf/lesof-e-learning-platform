<?php

namespace Tests\Feature\CompanyBankAccount;

use App\Enums\Role;
use App\Models\CompanyBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCompanyBankAccountTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // PATCH /api/admin/company-bank-accounts/{companyBankAccount}
    // -------------------------------------------------------

    public function test_admin_can_update_a_company_bank_account(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            ['bank_name' => 'Banque Populaire', 'account_holder' => 'Updated Holder'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.bank_name', 'Banque Populaire')
            ->assertJsonPath('data.account_holder', 'Updated Holder');

        $this->assertDatabaseHas('company_bank_accounts', [
            'id' => $account->id,
            'bank_name' => 'Banque Populaire',
            'account_holder' => 'Updated Holder',
        ]);
    }

    public function test_admin_can_partially_update_a_field(): void
    {
        $account = CompanyBankAccount::factory()->create();
        $originalHolder = $account->account_holder;

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            ['bank_name' => 'New Bank Name'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.bank_name', 'New Bank Name')
            ->assertJsonPath('data.account_holder', $originalHolder);
    }

    public function test_iban_must_be_unique_on_update(): void
    {
        $accountA = CompanyBankAccount::factory()->create();
        $accountB = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$accountA->id}",
            ['iban' => $accountB->iban],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['iban']]]);
    }

    public function test_iban_must_respect_length_constraints_on_update(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            ['iban' => 'SHORT'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['iban']]]);
    }

    public function test_updating_non_existent_account_returns_404(): void
    {
        $response = $this->patchJson(
            '/api/admin/company-bank-accounts/' . fake()->uuid(),
            ['bank_name' => 'Ghost Bank'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_update_a_company_bank_account(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            ['bank_name' => 'Hack Bank'],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            ['bank_name' => 'Hack Bank']
        );

        $response->assertStatus(403);
    }

    // -------------------------------------------------------
    // PATCH /api/admin/company-bank-accounts/{companyBankAccount}/status
    // -------------------------------------------------------

    public function test_admin_can_deactivate_a_company_bank_account(): void
    {
        $account = CompanyBankAccount::factory()->active()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            ['is_active' => false],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('company_bank_accounts', [
            'id' => $account->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_reactivate_a_company_bank_account(): void
    {
        $account = CompanyBankAccount::factory()->inactive()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            ['is_active' => true],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('company_bank_accounts', [
            'id' => $account->id,
            'is_active' => true,
        ]);
    }

    public function test_status_update_requires_is_active_field(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            [],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['is_active']]]);
    }

    public function test_status_update_requires_boolean_value(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            ['is_active' => 'not_a_boolean'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['is_active']]]);
    }

    public function test_user_cannot_update_status(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            ['is_active' => false],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_to_status_is_rejected(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->patchJson(
            "/api/admin/company-bank-accounts/{$account->id}/status",
            ['is_active' => false]
        );

        $response->assertStatus(403);
    }
}
