<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\GenericUser;

class AccountPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Account $account): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Account $account): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(Account $account): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(Account $account): bool
    {
        return false;
    }

    public function updateStatus(GenericUser $user, Account $account): bool
    {
        return $user->role === Role::ADMIN->value;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(GenericUser $user, Account $model): bool
    {
        return $user->getAuthIdentifier() === $model->id || $user->role === Role::ADMIN->value;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(Account $account): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(Account $account): bool
    {
        return false;
    }
}
