<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Services\InternalContestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalContestController extends Controller
{
    public function __construct(
        public InternalContestService $internalContestService
    ) {
    }

    public function getCheckoutContext(Request $request, Contest $contest): JsonResponse
    {
        $validated = $request->validate([
            'user-id' => ['required', 'uuid'],
        ]);

        $context = $this->internalContestService->getCheckoutContext(
            $contest,
            $validated['user-id']
        );

        return response()->json($context);
    }
}