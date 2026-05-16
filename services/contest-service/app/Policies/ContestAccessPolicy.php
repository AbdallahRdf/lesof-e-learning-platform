<?php

namespace App\Policies;

use App\Enums\Role;
use Illuminate\Auth\GenericUser;

class ContestAccessPolicy
{
    public function adminCreate(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function adminDelete(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }
}
