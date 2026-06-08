<?php

namespace App\Services;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Jobs\PaymentFailed;
use App\Jobs\PaymentSucceeded;
use App\Models\Payment;
use App\Models\BankTransfer;
use App\Models\PaymentAuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PaymentService
{
    public function listPayments(array $filters, int $perPage): LengthAwarePaginator
    {
        return Payment::query()
            ->with($this->paymentMethodEagerLoad())
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['type']), function ($query) use ($filters) {
                $query->where('payment_method_type', $filters['type']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function listUserPayments(string $userId, array $filters, int $perPage): LengthAwarePaginator
    {
        return Payment::query()
            ->where('user_id', $userId)
            ->with($this->paymentMethodEagerLoad())
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadPaymentMethod(Payment $payment): Payment
    {
        return $payment->load($this->paymentMethodEagerLoad());
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentMethodEagerLoad(): array
    {
        return [
            'payment_method' => function ($morphTo) {
                $morphTo->morphWith([
                    BankTransfer::class => ['companyBankAccount'],
                ]);
            },
        ];
    }

    public function resolve(Payment $payment, PaymentStatus $newStatus, ?string $rejectionReason, $admin): Payment
    {
        if ($payment->payment_method_type !== PaymentMethodType::BANK_TRANSFER) {
            throw new InvalidArgumentException('Only manual bank transfer payments can be resolved via this action.');
        }

        if ($payment->status !== PaymentStatus::PENDING) {
            throw new ConflictHttpException('The payment is already resolved.');
        }

        return DB::transaction(function () use ($payment, $newStatus, $rejectionReason, $admin) {
            $fromStatus = $payment->status;

            $payment->update(['status' => $newStatus]);

            $payment->payment_method->update([
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
                'rejection_reason' => $newStatus === PaymentStatus::FAILED ? $rejectionReason : null,
            ]);

            PaymentAuditLog::create([
                'payment_id' => $payment->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'actor_id' => $admin->id,
                'action_description' => $newStatus === PaymentStatus::SUCCESS
                    ? 'Bank transfer validated by admin.'
                    : 'Bank transfer rejected by admin: ' . $rejectionReason,
            ]);

            if ($newStatus === PaymentStatus::SUCCESS) {
                $metadata = [
                    'email' => $payment->user_email,
                    'firstName' => $payment->user_first_name,
                    'lastName' => $payment->user_last_name,
                    'purchasableTitle' => $payment->purchasable_title,
                    'purchasableSlug' => $payment->purchasable_slug,
                    'amount' => (string) $payment->amount->getAmount(),
                    'currency' => $payment->currency,
                ];

                PaymentSucceeded::dispatch(
                    paymentId: $payment->id,
                    userId: $payment->user_id,
                    purchasableType: $payment->purchasable_type->value,
                    purchasableId: $payment->purchasable_id,
                    metadata: $metadata
                )->onQueue("payment.payment.succeeded");
            } else {
                PaymentFailed::dispatch(
                    email: $payment->user_email,
                    firstName: $payment->user_first_name,
                    lastName: $payment->user_last_name,
                    rejectionReason: $rejectionReason,
                    purchasableType: $payment->purchasable_type->value,
                    purchasableTitle: $payment->purchasable_title,
                    purchasableSlug: $payment->purchasable_slug,
                    amount: (string) $payment->amount->getAmount(),
                    currency: $payment->currency,
                )->onQueue("payment.payment.failed");
            }

            return $payment->refresh()->load('payment_method');
        });
    }
}