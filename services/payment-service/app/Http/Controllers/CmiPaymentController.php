<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cmi\InitiateCmiPaymentRequest;
use App\Services\CmiPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CmiPaymentController extends Controller
{
    public function __construct(
        private readonly CmiPaymentService $cmiPaymentService,
    ) {
    }

    public function initiate(InitiateCmiPaymentRequest $request): JsonResponse
    {
        $result = $this->cmiPaymentService->initiate(
            $request->validated(),
            Auth::user()
        );

        return response()->json($result);
    }

    public function callback(Request $request): Response
    {
        return $this->cmiPaymentService->handleCallback($request->all());
    }
}
