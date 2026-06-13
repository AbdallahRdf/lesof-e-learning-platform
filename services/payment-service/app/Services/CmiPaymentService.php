<?php

namespace App\Services;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Jobs\PaymentFailed;
use App\Jobs\PaymentSucceeded;
use App\Models\GatewayPayment;
use App\Models\Payment;
use App\Models\PaymentAuditLog;
use App\Services\Cmi\CmiHashService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CmiPaymentService
{
    private const PROVIDER_NAME = 'cmi';

    private const CURRENCY_CODE = '504';

    public function __construct(
        private readonly CmiHashService $cmiHashService,
        private readonly InternalClientService $internalClientService,
    ) {
    }

    /**
     * @param  array{purchasable_type: string, purchasable_id: string}  $data
     * @return array<string, mixed>
     */
    public function initiate(array $data, object $user): array
    {
        $purchasableData = $this->internalClientService->getPurchasableData(
            $data['purchasable_id'],
            $data['purchasable_type'],
            $user->id
        );

        if (!$purchasableData['can_purchase']) {
            throw new ConflictHttpException($purchasableData['reason']);
        }

        $amount = $this->formatAmount((string) $purchasableData['price']);

        return DB::transaction(function () use ($data, $user, $purchasableData, $amount) {
            $gatewayPayment = GatewayPayment::create([
                'provider_name' => self::PROVIDER_NAME,
                'provider_transaction_id' => null,
                'client_secret' => null,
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
                'currency' => 'MAD',
                'status' => PaymentStatus::PENDING,
            ]);

            $payment->payment_method()->associate($gatewayPayment);
            $payment->save();

            PaymentAuditLog::create([
                'payment_id' => $payment->id,
                'from_status' => null,
                'to_status' => PaymentStatus::PENDING,
                'actor_id' => $user->id,
                'action_description' => 'CMI payment initiated by user.',
            ]);

            $formParameters = $this->buildFormParameters($payment, $user, $amount);
            $formParameters['HASH'] = $this->cmiHashService->generate(
                $formParameters,
                config('services.cmi.store_key')
            );

            $gatewayPayment->update([
                'raw_response_payload' => $formParameters,
            ]);

            return [
                'gateway_url' => config('services.cmi.gateway_url'),
                'payment_id' => $payment->id,
                'form_parameters' => $formParameters,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleCallback(array $payload): Response
    {
        if (!$this->cmiHashService->verify($payload, config('services.cmi.store_key'))) {
            throw new BadRequestHttpException('Invalid CMI callback signature.');
        }

        $orderId = (string) ($payload['oid'] ?? '');
        if ($orderId === '') {
            throw new BadRequestHttpException('Missing order identifier in CMI callback.');
        }

        $payment = Payment::query()
            ->where('id', $orderId)
            ->where('payment_method_type', PaymentMethodType::GATEWAY_PAYMENT)
            ->with('payment_method')
            ->first();

        if ($payment === null) {
            throw new NotFoundHttpException('Payment not found for the provided order identifier.');
        }

        $callbackAmount = $this->formatAmount((string) ($payload['amount'] ?? ''));
        $storedAmount = $this->formatAmount((string) $payment->amount->getAmount());

        if (bccomp($callbackAmount, $storedAmount, 2) !== 0) {
            throw new AccessDeniedHttpException('Callback amount does not match the stored payment amount.');
        }

        $procReturnCode = (string) ($payload['ProcReturnCode'] ?? '');

        return DB::transaction(function () use ($payment, $payload, $procReturnCode) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->with('payment_method')
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedPayment->status, [PaymentStatus::SUCCESS, PaymentStatus::FAILED], true)) {
                return $this->buildCallbackResponse($lockedPayment->status);
            }

            if ($procReturnCode === '00') {
                $this->markPaymentSuccessful($lockedPayment, $payload);

                return $this->plainTextResponse('ACTION=POSTAUTH');
            }

            $this->markPaymentFailed($lockedPayment, $payload);

            return $this->plainTextResponse('APPROVED');
        });
    }

    /**
     * @return array<string, string>
     */
    private function buildFormParameters(Payment $payment, object $user, string $amount): array
    {
        return [
            'clientid' => config('services.cmi.client_id'),
            'amount' => $amount,
            'currency' => self::CURRENCY_CODE,
            'oid' => $payment->id,
            'okUrl' => config('services.cmi.ok_url'),
            'failUrl' => config('services.cmi.fail_url'),
            'shopurl' => config('services.cmi.shop_url'),
            'CallbackURL' => config('services.cmi.callback_url'),
            'storetype' => config('services.cmi.store_type'),
            'rnd' => Str::uuid()->toString(),
            'hashAlgorithm' => config('services.cmi.hash_algorithm'),
            'encoding' => config('services.cmi.encoding'),
            'email' => $user->email,
            'BillToName' => trim($user->first_name . ' ' . $user->last_name),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaymentSuccessful(Payment $payment, array $payload): void
    {
        $fromStatus = $payment->status;

        $payment->update(['status' => PaymentStatus::SUCCESS]);

        $payment->payment_method->update([
            'provider_transaction_id' => (string) ($payload['TransId'] ?? $payload['transId'] ?? null),
            'raw_response_payload' => $payload,
        ]);

        PaymentAuditLog::create([
            'payment_id' => $payment->id,
            'from_status' => $fromStatus,
            'to_status' => PaymentStatus::SUCCESS,
            'actor_id' => null,
            'action_description' => 'CMI payment succeeded via callback.',
        ]);

        $this->dispatchPaymentSucceeded($payment);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaymentFailed(Payment $payment, array $payload): void
    {
        $fromStatus = $payment->status;
        $failureReason = (string) ($payload['ErrMsg'] ?? $payload['Response'] ?? 'CMI payment failed.');

        $payment->update(['status' => PaymentStatus::FAILED]);

        $payment->payment_method->update([
            'raw_response_payload' => $payload,
        ]);

        PaymentAuditLog::create([
            'payment_id' => $payment->id,
            'from_status' => $fromStatus,
            'to_status' => PaymentStatus::FAILED,
            'actor_id' => null,
            'action_description' => 'CMI payment failed via callback: ' . $failureReason,
        ]);

        $this->dispatchPaymentFailed($payment, $failureReason);
    }

    private function buildCallbackResponse(PaymentStatus $status): Response
    {
        return $status === PaymentStatus::SUCCESS
            ? $this->plainTextResponse('ACTION=POSTAUTH')
            : $this->plainTextResponse('APPROVED');
    }

    private function plainTextResponse(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function formatAmount(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function dispatchPaymentSucceeded(Payment $payment): void
    {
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
        )->onQueue('payment.payment.succeeded');
    }

    private function dispatchPaymentFailed(Payment $payment, string $failureReason): void
    {
        PaymentFailed::dispatch(
            email: $payment->user_email,
            firstName: $payment->user_first_name,
            lastName: $payment->user_last_name,
            rejectionReason: $failureReason,
            purchasableType: $payment->purchasable_type->value,
            purchasableTitle: $payment->purchasable_title,
            purchasableSlug: $payment->purchasable_slug,
            amount: (string) $payment->amount->getAmount(),
            currency: $payment->currency,
        )->onQueue('payment.payment.failed');
    }
}
