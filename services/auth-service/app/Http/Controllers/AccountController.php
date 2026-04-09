<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountStatusRequest;
use App\Models\Account;
use App\Services\AccountManagementService;
use Illuminate\Http\Response;

class AccountController extends Controller
{
    public function updateStatus(Account $account, UpdateAccountStatusRequest $request, AccountManagementService $accountManagementService): Response
    {
        $accountManagementService->changeStatus($account, $request->validated());

        return response()->noContent();
    }
}
