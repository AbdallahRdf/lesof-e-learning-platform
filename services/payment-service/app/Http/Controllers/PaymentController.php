<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\Payment\ListPaymentsRequest;
use App\Http\Requests\Payment\ResolvePaymentRequest;
use App\Http\Requests\Payment\UserPaymentHistoryRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {
    }

    public function index(ListPaymentsRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('list', Payment::class);

        $perPage = (int) $request->validated('per_page', 15);
        $filters = $request->only(['status', 'type']);

        $payments = $this->paymentService->listPayments($filters, $perPage);

        return PaymentResource::collection($payments);
    }

    public function resolve(ResolvePaymentRequest $request, Payment $payment): PaymentResource
    {
        Gate::authorize('resolve', $payment);

        $statusEnum = $request->enum('status', PaymentStatus::class);
        $rejectionReason = $request->input('rejection_reason');

        $resolvedPayment = $this->paymentService->resolve(
            $payment,
            $statusEnum,
            $rejectionReason,
            auth()->user()
        );

        return new PaymentResource($resolvedPayment);
    }

    public function userHistory(UserPaymentHistoryRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->validated('per_page', 15);
        $filters = $request->only(['status']);

        $payments = $this->paymentService->listUserPayments(
            auth()->id(),
            $filters,
            $perPage
        );

        return PaymentResource::collection($payments);
    }

    public function userShow(Payment $payment): PaymentResource
    {
        Gate::authorize('view', $payment);

        $payment = $this->paymentService->loadPaymentMethod($payment);

        return new PaymentResource($payment);
    }
}