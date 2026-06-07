<?php

namespace Tests\Feature\BankTransfer;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PurchasableType;
use App\Enums\Role;
use App\Models\CompanyBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubmitBankTransferTest extends TestCase
{
    use RefreshDatabase;

    private function getValidPayload(array $overrides = []): array
    {
        $account = CompanyBankAccount::factory()->active()->create();

        return array_merge([
            'purchasable_type' => PurchasableType::COURSE->value,
            'purchasable_id' => fake()->uuid(),
            'amount' => 199.99,
            'currency' => 'USD',
            'company_bank_account_id' => $account->id,
            'reference_number' => 'REF-2024-0001',
            'justification_path' => 'bank-transfers/' . fake()->uuid() . '.pdf',
        ], $overrides);
    }

    // -------------------------------------------------------
    // POST /api/payments/bank-transfer
    // -------------------------------------------------------

    public function test_authenticated_user_can_submit_bank_transfer(): void
    {
        Bus::fake();

        $userId = fake()->uuid();
        $payload = $this->getValidPayload();

        Http::fake([
            '*' => Http::response([
                'can_purchase' => true,
                'title' => 'Sample Title',
                'slug' => 'sample-title',
                'price' => $payload['amount'],
                'currency' => $payload['currency'],
            ], 200),
        ]);

        $response = $this->postJson(
            '/api/payments/bank-transfer',
            $payload,
            $this->getAuthHeaders(Role::USER->value, $userId)
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.status', PaymentStatus::PENDING->value)
            ->assertJsonPath('data.payment_method_type', PaymentMethodType::BANK_TRANSFER->value)
            ->assertJsonPath('data.user_id', $userId)
            ->assertJsonStructure([
                'data' => ['id', 'user_id', 'status', 'payment_method_type', 'bank_transfer', 'created_at'],
            ]);

        $this->assertDatabaseHas('payments', [
            'user_id' => $userId,
            'status' => PaymentStatus::PENDING->value,
            'payment_method_type' => PaymentMethodType::BANK_TRANSFER->value,
        ]);

        $this->assertDatabaseHas('bank_transfers', [
            'reference_number' => $payload['reference_number'],
            'justification_path' => $payload['justification_path'],
        ]);

        $this->assertDatabaseHas('payment_audit_logs', [
            'to_status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function test_submission_fails_when_company_bank_account_does_not_exist(): void
    {
        $payload = $this->getValidPayload(['company_bank_account_id' => fake()->uuid()]);

        $response = $this->postJson(
            '/api/payments/bank-transfer',
            $payload,
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['company_bank_account_id']]]);
    }

    public function test_submission_requires_all_fields(): void
    {
        $response = $this->postJson(
            '/api/payments/bank-transfer',
            [],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'details' => [
                        'purchasable_type',
                        'purchasable_id',
                        'company_bank_account_id',
                        'reference_number',
                        'justification_path',
                    ],
                ],
            ]);
    }

    public function test_submission_fails_with_invalid_purchasable_type(): void
    {
        $account = CompanyBankAccount::factory()->create();

        $response = $this->postJson(
            '/api/payments/bank-transfer',
            $this->getValidPayload(['purchasable_type' => 'INVALID']),
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['purchasable_type']]]);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->postJson('/api/payments/bank-transfer', $this->getValidPayload());

        $response->assertStatus(403);
    }
}
