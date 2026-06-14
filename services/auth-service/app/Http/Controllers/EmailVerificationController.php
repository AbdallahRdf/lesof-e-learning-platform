<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\CompleteEmailVerificationRequest;
use App\Http\Requests\Auth\RequestEmailVerificationRequest;
use App\Models\Account;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\JsonResponse;

class EmailVerificationController extends Controller
{
    public function __construct(
        protected EmailVerificationService $emailVerificationService
    ) {
    }

    public function request(RequestEmailVerificationRequest $request): JsonResponse
    {
        $account = Account::where('email', $request->validated('email'))->firstOrFail();

        $this->emailVerificationService->requestVerification($account);

        return response()->json(null, 204);
    }

    public function complete(CompleteEmailVerificationRequest $request): JsonResponse
    {
        $this->emailVerificationService->completeVerification($request->validated('token'));

        return response()->json(null, 204);
    }
}
