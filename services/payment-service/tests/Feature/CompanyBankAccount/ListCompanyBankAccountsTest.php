<?php

namespace Tests\Feature\CompanyBankAccount;

use App\Enums\Role;
use App\Models\CompanyBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListCompanyBankAccountsTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------
    // GET /api/admin/company-bank-accounts  (Admin filtered list)
    // -------------------------------------------------------

    public function test_admin_can_list_all_company_bank_accounts(): void
    {
        CompanyBankAccount::factory()->count(3)->create();

        $response = $this->getJson(
            '/api/admin/company-bank-accounts',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'bank_name', 'account_holder', 'iban', 'swift_bic', 'is_active', 'created_at']],
                'meta',
                'links',
            ]);
    }

    public function test_admin_can_filter_active_accounts(): void
    {
        CompanyBankAccount::factory()->active()->count(2)->create();
        CompanyBankAccount::factory()->inactive()->create();

        $response = $this->getJson(
            '/api/admin/company-bank-accounts?active=true',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(2, 'data');
    }

    public function test_admin_can_filter_inactive_accounts(): void
    {
        CompanyBankAccount::factory()->active()->count(2)->create();
        CompanyBankAccount::factory()->inactive()->count(3)->create();

        $response = $this->getJson(
            '/api/admin/company-bank-accounts?active=false',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(3, 'data');
    }

    public function test_list_is_paginated(): void
    {
        CompanyBankAccount::factory()->count(20)->create();

        $response = $this->getJson(
            '/api/admin/company-bank-accounts?per_page=5',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 20);
    }

    public function test_user_cannot_access_admin_list(): void
    {
        $response = $this->getJson(
            '/api/admin/company-bank-accounts',
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/admin/company-bank-accounts');

        $response->assertStatus(403);
    }

    // -------------------------------------------------------
    // GET /api/company-bank-accounts  (Public active list)
    // -------------------------------------------------------

    public function test_any_user_can_list_active_accounts(): void
    {
        CompanyBankAccount::factory()->active()->count(2)->create();
        CompanyBankAccount::factory()->inactive()->create();

        $response = $this->getJson(
            '/api/company-bank-accounts',
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'bank_name', 'account_holder', 'iban', 'swift_bic', 'is_active', 'created_at']],
            ]);
    }

    public function test_active_list_excludes_inactive_accounts(): void
    {
        CompanyBankAccount::factory()->active()->create();
        CompanyBankAccount::factory()->inactive()->count(3)->create();

        $response = $this->getJson(
            '/api/company-bank-accounts',
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(200)->assertJsonCount(1, 'data');

        foreach ($response->json('data') as $account) {
            $this->assertTrue($account['is_active']);
        }
    }

    public function test_unauthenticated_request_to_active_list_is_rejected(): void
    {
        $response = $this->getJson('/api/company-bank-accounts');

        $response->assertStatus(403);
    }
}
