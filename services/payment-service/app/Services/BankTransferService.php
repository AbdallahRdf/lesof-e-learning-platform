<?php

namespace App\Services;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Models\BankTransfer;
use App\Models\Payment;
use App\Models\PaymentAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class BankTransferService
{
    public function __construct(
        private readonly InternalClientService $internalClientService
    ) {
    }

    public function getJustificationUploadUrl(string $extension): array
    {
        $path = 'bank-transfers/' . Str::uuid() . '.' . $extension;

        $uploadUrl = Storage::disk('s3')->temporaryUploadUrl(
            $path,
            now()->addMinutes(15)
        );

        return [
            'upload_url' => $uploadUrl,
            'path' => $path,
        ];
    }

    public function submit(array $data, $user): Payment
    {
        // Idempotency Guard: Explicitly stop duplicate pending MANUAL bank transfers
        $hasPendingBankTransfer = Payment::where('user_id', $user->id)
            ->where('purchasable_type', $data['purchasable_type'])
            ->where('purchasable_id', $data['purchasable_id'])
            ->where('status', PaymentStatus::PENDING)
            ->where('payment_method_type', PaymentMethodType::BANK_TRANSFER)
            ->exists();

        if ($hasPendingBankTransfer) {
            throw new ConflictHttpException(
                'You have already submitted a bank transfer request for this item. Please wait for administrative review.'
            );
        }

        $purchasableData = $this->internalClientService->getPurchasableData(
            $data['purchasable_id'],
            $data['purchasable_type'],
            $user->id
        );

        if (!$purchasableData['can_purchase']) {
            throw new ConflictHttpException($purchasableData['reason']);
        }

        return DB::transaction(function () use ($data, $user, $purchasableData) {

            $bankTransfer = BankTransfer::create([
                'company_bank_account_id' => $data['company_bank_account_id'],
                'justification_path' => $data['justification_path'],
                'reference_number' => $data['reference_number'],
            ]);

            $payment = new Payment([
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_first_name' => $user->first_name,
                'user_last_name' => $user->last_name,
                'purchasable_type' => $data['purchasable_type'],
                'purchasable_id' => $data['purchasable_id'],
                'purchasable_title' => $purchasableData['title'],
                'purchasable_slug' => $purchasableData['slug'],
                'amount' => $purchasableData['price'],
                'currency' => strtoupper($purchasableData['currency']),
                'status' => PaymentStatus::PENDING,
            ]);

            // This dynamically populates the _type and _id fields using Eloquent's morph maps.
            $payment->payment_method()->associate($bankTransfer);

            $payment->save();

            PaymentAuditLog::create([
                'payment_id' => $payment->id,
                'from_status' => null,
                'to_status' => PaymentStatus::PENDING,
                'actor_id' => $user->id,
                'action_description' => 'Bank transfer submitted by user.',
            ]);

            return $payment->load('payment_method');
        });
    }
}
