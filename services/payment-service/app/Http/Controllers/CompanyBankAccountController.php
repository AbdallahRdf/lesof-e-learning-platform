<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyBankAccount\StoreCompanyBankAccountRequest;
use App\Http\Requests\CompanyBankAccount\UpdateCompanyBankAccountRequest;
use App\Http\Requests\CompanyBankAccount\UpdateCompanyBankAccountStatusRequest;
use App\Http\Resources\CompanyBankAccountResource;
use App\Models\CompanyBankAccount;
use App\Services\CompanyBankAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanyBankAccountController extends Controller
{
    public function __construct(
        private readonly CompanyBankAccountService $companyBankAccountService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', CompanyBankAccount::class);

        $perPage = (int) $request->input('per_page', 15);
        $filters = [];

        if ($request->has('active')) {
            $filters['is_active'] = filter_var($request->input('active'), FILTER_VALIDATE_BOOLEAN);
        }

        $accounts = $this->companyBankAccountService->listAccounts($filters, $perPage);

        return CompanyBankAccountResource::collection($accounts);
    }

    public function getActiveAccounts(): AnonymousResourceCollection
    {
        $accounts = $this->companyBankAccountService->getActiveAccounts();
        return CompanyBankAccountResource::collection($accounts);
    }

    public function store(StoreCompanyBankAccountRequest $request): CompanyBankAccountResource
    {
        Gate::authorize('create', CompanyBankAccount::class);
        $account = $this->companyBankAccountService->createAccount($request->validated());
        return new CompanyBankAccountResource($account);
    }

    public function show(CompanyBankAccount $companyBankAccount): CompanyBankAccountResource
    {
        return new CompanyBankAccountResource($companyBankAccount);
    }

    public function update(UpdateCompanyBankAccountRequest $request, CompanyBankAccount $companyBankAccount): CompanyBankAccountResource
    {
        Gate::authorize('update', $companyBankAccount);
        $account = $this->companyBankAccountService->updateAccount($companyBankAccount, $request->validated());
        return new CompanyBankAccountResource($account);
    }

    public function updateStatus(UpdateCompanyBankAccountStatusRequest $request, CompanyBankAccount $companyBankAccount): CompanyBankAccountResource
    {
        Gate::authorize('update', $companyBankAccount);
        $account = $this->companyBankAccountService->updateStatus($companyBankAccount, $request->validated('is_active'));
        return new CompanyBankAccountResource($account);
    }
}
