<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\GenericUser;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN->value;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param GenericUser $user (The virtual user from our middleware)
     * @param User $model (The user record we are trying to change)
     */
    public function update(GenericUser $user, User $model): bool
    {
        return $user->getAuthIdentifier() === $model->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(GenericUser $user, User $model): bool
    {
        return $user->getAuthIdentifier() === $model->id || $user->role === Role::ADMIN->value;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}