<?php

namespace Tests\Feature\BankTransfer;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Jobs\PaymentSucceeded;
use App\Jobs\PaymentFailed;
use App\Models\BankTransfer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ResolveBankTransferTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingBankTransferPayment(): array
    {
        $transfer = BankTransfer::factory()->create();

        $payment = Payment::factory()->create([
            'payment_method_type' => PaymentMethodType::BANK_TRANSFER,
            'payment_method_id' => $transfer->id,
            'status' => PaymentStatus::PENDING,
        ]);

        return [$payment, $transfer];
    }

    // -------------------------------------------------------
    // PUT /api/payments/{payment}/status
    // -------------------------------------------------------

    public function test_admin_can_validate_a_pending_bank_transfer(): void
    {
        Queue::fake();

        [$payment, $transfer] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'success'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.status', PaymentStatus::SUCCESS->value);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::SUCCESS->value,
        ]);

        $this->assertDatabaseHas('bank_transfers', [
            'id' => $transfer->id,
            'rejection_reason' => null,
        ]);

        $this->assertDatabaseHas('payment_audit_logs', [
            'payment_id' => $payment->id,
            'to_status' => PaymentStatus::SUCCESS->value,
        ]);

        Queue::assertPushedOn('payment.payment.succeeded', PaymentSucceeded::class);
    }

    public function test_admin_can_reject_a_pending_bank_transfer(): void
    {
        Queue::fake();

        [$payment, $transfer] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'failed', 'rejection_reason' => 'Receipt does not match the amount.'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.status', PaymentStatus::FAILED->value);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::FAILED->value,
        ]);

        $this->assertDatabaseHas('bank_transfers', [
            'id' => $transfer->id,
            'rejection_reason' => 'Receipt does not match the amount.',
        ]);

        $this->assertDatabaseHas('payment_audit_logs', [
            'payment_id' => $payment->id,
            'to_status' => PaymentStatus::FAILED->value,
        ]);

        Queue::assertPushedOn('payment.payment.failed', PaymentFailed::class);
    }

    public function test_rejection_requires_a_rejection_reason(): void
    {
        Queue::fake();

        [$payment] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'failed'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['rejection_reason']]]);

        Queue::assertNothingPushed();
    }

    public function test_resolve_requires_a_valid_status(): void
    {
        [$payment] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'INVALID'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['status']]]);
    }

    public function test_resolving_a_non_existent_payment_returns_404(): void
    {
        $response = $this->putJson(
            '/api/payments/bank-transfers/' . fake()->uuid(),
            ['status' => 'success'],
            $this->getAuthHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_user_cannot_resolve_a_bank_transfer(): void
    {
        [$payment] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'success'],
            $this->getAuthHeaders(Role::USER->value)
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        [$payment] = $this->createPendingBankTransferPayment();

        $response = $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'success']
        );

        $response->assertStatus(403);
    }

    public function test_rabbitmq_job_carries_correct_payment_data(): void
    {
        Queue::fake();

        [$payment] = $this->createPendingBankTransferPayment();
        $adminId = fake()->uuid();

        $this->putJson(
            "/api/payments/{$payment->id}/status",
            ['status' => 'success'],
            $this->getAuthHeaders(Role::ADMIN->value, $adminId)
        );

        Queue::assertPushed(PaymentSucceeded::class, function (PaymentSucceeded $job) use ($payment) {
            return $job->paymentId === $payment->id
                && $job->userId === $payment->user_id
                && $job->purchasableType === $payment->purchasable_type->value
                && $job->purchasableId === $payment->purchasable_id
                && $job->metadata['amount'] === (string) $payment->amount->getAmount();
        });
    }
}
