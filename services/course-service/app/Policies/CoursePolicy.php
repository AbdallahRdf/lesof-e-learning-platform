<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Course;
use Illuminate\Auth\GenericUser;

class CoursePolicy
{
    public function create(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function update(GenericUser $user, Course $course): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function delete(GenericUser $user, Course $course): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function restore(GenericUser $user, Course $course): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function forceDelete(GenericUser $user, Course $course): bool
    {
        return $user->role === Role::ADMIN;
    }
}
