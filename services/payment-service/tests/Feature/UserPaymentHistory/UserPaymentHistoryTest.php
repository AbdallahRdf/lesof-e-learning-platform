<?php

namespace Tests\Feature\UserPaymentHistory;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\BankTransfer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPaymentHistoryTest extends TestCase
{
    use RefreshDatabase;

    private string $userId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userId = fake()->uuid();
    }

    private function createBankTransferPayment(array $paymentOverrides = [], array $transferOverrides = []): Payment
    {
        $transfer = BankTransfer::factory()->create($transferOverrides);

        return Payment::factory()->create(array_merge([
            'payment_method_type' => PaymentMethodType::BANK_TRANSFER,
            'payment_method_id' => $transfer->id,
            'status' => PaymentStatus::PENDING,
        ], $paymentOverrides));
    }

    private function getStudentHeaders(?string $userId = null): array
    {
        return $this->getAuthHeaders(Role::USER->value, $userId ?? $this->userId);
    }

    // -------------------------------------------------------
    // GET /api/me/payments
    // -------------------------------------------------------

    public function test_student_can_view_own_paginated_payment_history(): void
    {
        $this->createBankTransferPayment(['user_id' => $this->userId]);
        $this->createBankTransferPayment(['user_id' => $this->userId]);
        $this->createBankTransferPayment(['user_id' => $this->userId]);
        $this->createBankTransferPayment(['user_id' => fake()->uuid()]);

        $response = $this->getJson(
            '/api/me/payments',
            $this->getStudentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'status', 'payment_method_type', 'bank_transfer']],
                'meta',
                'links',
            ])
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_student_can_filter_payment_history_by_status(): void
    {
        $this->createBankTransferPayment([
            'user_id' => $this->userId,
            'status' => PaymentStatus::PENDING,
        ]);
        $this->createBankTransferPayment([
            'user_id' => $this->userId,
            'status' => PaymentStatus::SUCCESS,
        ]);
        $this->createBankTransferPayment([
            'user_id' => $this->userId,
            'status' => PaymentStatus::FAILED,
        ]);
        $this->createBankTransferPayment([
            'user_id' => $this->userId,
            'status' => PaymentStatus::PENDING,
        ]);

        $response = $this->getJson(
            '/api/me/payments?status=pending',
            $this->getStudentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', PaymentStatus::PENDING->value)
            ->assertJsonPath('data.1.status', PaymentStatus::PENDING->value);
    }

    public function test_student_payment_history_does_not_include_other_users_payments_when_filtering(): void
    {
        $this->createBankTransferPayment([
            'user_id' => $this->userId,
            'status' => PaymentStatus::PENDING,
        ]);
        $this->createBankTransferPayment([
            'user_id' => fake()->uuid(),
            'status' => PaymentStatus::PENDING,
        ]);

        $response = $this->getJson(
            '/api/me/payments?status=pending',
            $this->getStudentHeaders()
        );

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_student_payment_history_is_paginated(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->createBankTransferPayment(['user_id' => $this->userId]);
        }

        $response = $this->getJson(
            '/api/me/payments?per_page=5',
            $this->getStudentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 20);
    }

    public function test_invalid_status_filter_is_rejected_for_user_history(): void
    {
        $response = $this->getJson(
            '/api/me/payments?status=invalid',
            $this->getStudentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['status']]]);
    }

    public function test_unauthenticated_request_to_user_history_is_rejected(): void
    {
        $response = $this->getJson('/api/me/payments');

        $response->assertStatus(403);
    }

    // -------------------------------------------------------
    // GET /api/me/payments/{payment}
    // -------------------------------------------------------

    public function test_student_can_view_own_payment_details(): void
    {
        $payment = $this->createBankTransferPayment(['user_id' => $this->userId]);

        $response = $this->getJson(
            '/api/me/payments/' . $payment->id,
            $this->getStudentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.user_id', $this->userId)
            ->assertJsonStructure([
                'data' => ['id', 'status', 'payment_method_type', 'bank_transfer'],
            ]);
    }

    public function test_student_cannot_view_another_users_payment(): void
    {
        $payment = $this->createBankTransferPayment(['user_id' => fake()->uuid()]);

        $response = $this->getJson(
            '/api/me/payments/' . $payment->id,
            $this->getStudentHeaders()
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_to_user_payment_show_is_rejected(): void
    {
        $payment = $this->createBankTransferPayment(['user_id' => $this->userId]);

        $response = $this->getJson('/api/me/payments/' . $payment->id);

        $response->assertStatus(403);
    }
}
