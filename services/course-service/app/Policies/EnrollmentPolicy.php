<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Enrollment;
use Illuminate\Auth\GenericUser;

class EnrollmentPolicy
{
    public function delete(GenericUser $user, Enrollment $enrollment): bool
    {
        return $user->id === $enrollment->user_id;
    }

    public function adminCreate(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function adminDelete(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }
}
