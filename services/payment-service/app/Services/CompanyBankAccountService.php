<?php

namespace App\Services;

use App\Models\CompanyBankAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanyBankAccountService
{
    public function listAccounts(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = CompanyBankAccount::query();

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function getActiveAccounts(): Collection
    {
        return CompanyBankAccount::where('is_active', true)->latest()->get();
    }

    public function createAccount(array $data): CompanyBankAccount
    {
        return CompanyBankAccount::create([...$data, 'is_active' => true]);
    }

    public function updateAccount(CompanyBankAccount $account, array $data): CompanyBankAccount
    {
        $account->update($data);
        return $account;
    }

    public function updateStatus(CompanyBankAccount $account, bool $isActive): CompanyBankAccount
    {
        $account->update(['is_active' => $isActive]);
        return $account;
    }
}
