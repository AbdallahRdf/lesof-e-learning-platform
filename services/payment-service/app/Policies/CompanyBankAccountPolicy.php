<?php

namespace App\Policies;

use App\Models\CompanyBankAccount;
use App\Enums\Role;
use Illuminate\Auth\GenericUser;

class CompanyBankAccountPolicy
{
    public function viewAny(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function view(GenericUser $user, CompanyBankAccount $companyBankAccount): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function create(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function update(GenericUser $user, CompanyBankAccount $companyBankAccount): bool
    {
        return $user->role === Role::ADMIN;
    }
}
