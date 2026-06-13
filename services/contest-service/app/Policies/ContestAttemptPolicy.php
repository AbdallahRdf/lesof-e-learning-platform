<?php

namespace App\Policies;

use App\Models\ContestAttempt;
use Illuminate\Auth\GenericUser;

class ContestAttemptPolicy
{
    public function submit(GenericUser $user, ContestAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id;
    }

    public function update(GenericUser $user, ContestAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id;
    }

    public function view(GenericUser $user, ContestAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id;
    }
}
