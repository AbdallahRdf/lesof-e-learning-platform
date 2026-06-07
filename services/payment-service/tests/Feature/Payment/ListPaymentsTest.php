<?php

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\BankTransfer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function createBankTransferPayment(array $paymentOverrides = [], array $transferOverrides = []): Payment
    {
        $transfer = BankTransfer::factory()->create($transferOverrides);

        return Payment::factory()->create(array_merge([
            'payment_method_type' => PaymentMethodType::BANK_TRANSFER,
            'payment_method_id' => $transfer->id,
            'status' => PaymentStatus::PENDING,
        ], $paymentOverrides));
    }

    // -------------------------------------------------------
    // GET /api/payments
    // -------------------------------------------------------

    public function test_admin_can_list_all_payments(): void
    {
        $this->createBankTransferPayment();
        $this->createBankTransferPayment();
        $this->createBankTransferPayment();

        $response = $this->getJson(
            '/api/payments',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'status', 'payment_method_type', 'bank_transfer']],
                'meta',
                'links',
            ]);
    }

    public function test_admin_can_filter_pending_payments(): void
    {
        $this->createBankTransferPayment(['status' => PaymentStatus::PENDING]);
        $this->createBankTransferPayment(['status' => PaymentStatus::SUCCESS]);
        $this->createBankTransferPayment(['status' => PaymentStatus::FAILED]);

        $response = $this->getJson(
            '/api/payments?status=pending',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_validated_payments(): void
    {
        $this->createBankTransferPayment(['status' => PaymentStatus::PENDING]);
        $this->createBankTransferPayment(['status' => PaymentStatus::SUCCESS]);
        $this->createBankTransferPayment(['status' => PaymentStatus::SUCCESS]);

        $response = $this->getJson(
            '/api/payments?status=success',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(2, 'data');
    }

    public function test_admin_can_filter_failed_payments(): void
    {
        $this->createBankTransferPayment(['status' => PaymentStatus::PENDING]);
        $this->createBankTransferPayment(['status' => PaymentStatus::FAILED]);

        $response = $this->getJson(
            '/api/payments?status=failed',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_can_filter_by_type(): void
    {
        Payment::factory()->create(['payment_method_type' => PaymentMethodType::GATEWAY_PAYMENT]);
        $this->createBankTransferPayment();

        $response = $this->getJson(
            '/api/payments?type=gateway_payment',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $response = $this->getJson(
            '/api/payments?status=invalid',
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['status']]]);
    }

    public function test_user_cannot_access_admin_list(): void
    {
        $response = $this->getJson(
            '/api/payments',
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/payments');

        $response->assertStatus(403);
    }

    public function test_list_is_paginated(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->createBankTransferPayment();
        }

        $response = $this->getJson(
            '/api/payments?per_page=5',
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 20);
    }
}
