<?php

namespace Tests\Feature\CompanyBankAccount;

use App\Enums\Role;
use App\Models\CompanyBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowCompanyBankAccountTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // GET /api/admin/company-bank-accounts/{companyBankAccount}
    // -------------------------------------------------------

    public function test_admin_can_view_a_company_bank_account(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->getJson(
            "/api/admin/company-bank-accounts/{$account->id}",
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $account->id)
            ->assertJsonPath('data.bank_name', $account->bank_name)
            ->assertJsonPath('data.account_holder', $account->account_holder)
            ->assertJsonPath('data.iban', $account->iban)
            ->assertJsonStructure([
                'data' => ['id', 'bank_name', 'account_holder', 'iban', 'swift_bic', 'is_active', 'created_at'],
            ]);
    }

    public function test_viewing_non_existent_account_returns_404(): void
    {
        $response = $this->getJson(
            '/api/admin/company-bank-accounts/' . fake()->uuid(),
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->getJson("/api/admin/company-bank-accounts/{$account->id}");

        $response->assertStatus(403);
    }
}
