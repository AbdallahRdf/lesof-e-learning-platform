<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ContestAccess;
use App\Models\ContestMaterial;
use Illuminate\Auth\GenericUser;

class ContestMaterialPolicy
{
    public function getMaterialUploadUrl(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function create(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function delete(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function view(GenericUser $user, ContestMaterial $material): bool
    {
        if ($user->role === Role::ADMIN || !$material->contest->is_premium) {
            return true;
        }

        return ContestAccess::where('user_id', $user->id)->where('contest_id', $material->contest_id)->exists();
    }
}
