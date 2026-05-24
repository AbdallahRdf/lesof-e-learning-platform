<?php

namespace App\Policies;

use App\Enums\Role;
use Illuminate\Auth\GenericUser;

class ContestPolicy
{
    public function viewAdminCatalog(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function getContestUploadUrl(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function view(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function create(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function update(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function delete(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function restore(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function forceDelete(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }
}
