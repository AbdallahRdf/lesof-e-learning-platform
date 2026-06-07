<?php

namespace App\Http\Controllers;

use App\Http\Requests\BankTransfer\GetJustificationUploadUrlRequest;
use App\Http\Requests\BankTransfer\SubmitBankTransferRequest;
use App\Http\Resources\PaymentResource;
use App\Services\BankTransferService;
use \Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class BankTransferController extends Controller
{
    public function __construct(
        private readonly BankTransferService $bankTransferService,
    ) {
    }

    public function getUploadUrl(GetJustificationUploadUrlRequest $request): JsonResponse
    {
        $extension = $request->validated('extension');

        return response()->json(
            $this->bankTransferService->getJustificationUploadUrl($extension)
        );
    }

    public function submit(SubmitBankTransferRequest $request): JsonResponse
    {
        $payment = $this->bankTransferService->submit($request->validated(), Auth::user());

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }
}
