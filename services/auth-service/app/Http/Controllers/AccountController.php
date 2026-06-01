<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountStatusRequest;
use App\Models\Account;
use App\Services\AccountManagementService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Request;

class AccountController extends Controller
{
    public function updateStatus(UpdateAccountStatusRequest $request, Account $account, AccountManagementService $accountManagementService): Response
    {
        Gate::authorize('updateStatus', $account);

        $accountManagementService->changeStatus($account, $request->validated());

        return response()->noContent();
    }

    public function deleteAccount(Request $request, Account $account, AccountManagementService $accountManagementService): Response
    {
        Gate::authorize('delete', $account);

        $accountManagementService->deleteAccount($account);

        return response()->noContent();
    }
}
