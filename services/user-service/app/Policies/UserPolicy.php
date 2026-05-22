<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\GenericUser;

class UserPolicy
{
    public function viewAny(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN->value;
    }

    public function view(User $user, User $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(GenericUser $user, User $model): bool
    {
        return $user->getAuthIdentifier() === $model->id;
    }
}