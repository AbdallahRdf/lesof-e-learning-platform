<?php

namespace App\Policies;

use App\Enums\Role;
use Illuminate\Auth\GenericUser;

class LessonPolicy
{
    public function getLessonUploadUrl(GenericUser $user): bool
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
}
